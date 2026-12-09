<?php

namespace App\Http\Controllers\Module1\Equipment;

use App\Http\Controllers\Controller;
use App\Http\Requests\Module1\Equipment\EquipmentRequest;
use App\Models\Equipment;
use App\Models\LabVenue;
use App\Services\Module1\EquipmentAvailability;
use App\Services\Module1\EquipmentQr;
use Illuminate\Database\UniqueConstraintViolationException;
use App\Support\Search;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The equipment register (Module 1): one row per physical unit, each with its own QR reference.
 * Lab venues belong to Module 2 and are only read here.
 */
class EquipmentController extends Controller
{
    public function __construct(private readonly EquipmentQr $qr) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(EquipmentAvailability::ALL)],
            'venue' => ['nullable', 'integer'],
        ]);

        $search = trim($filters['q'] ?? '');
        $pattern = Search::contains($search);

        $equipment = Equipment::query()
            ->with('venue:venue_id,venue_name')
            ->when($search !== '', fn ($query) => $query->where(function ($inner) use ($search, $pattern) {
                $inner->where('equipment_QrCode', 'like', $pattern)
                    ->orWhere('equipment_name', 'like', $pattern)
                    ->orWhere('equipment_specifications', 'like', $pattern)
                    ->orWhere('equipment_owner', 'like', $pattern);

                if (ctype_digit($search)) {
                    $inner->orWhere('equipment_id', (int) $search);
                }
            }))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('equipment_availability_status', $status))
            ->when($filters['venue'] ?? null, fn ($query, $venue) => $query->where('venue_id', $venue))
            ->latest('equipment_id')
            ->paginate(20)
            ->withQueryString();

        return view('module1.equipment.index', [
            'equipment' => $equipment,
            'filters' => ['q' => $search, 'status' => $filters['status'] ?? null, 'venue' => $filters['venue'] ?? null],
            'venues' => $this->venues(),
            'total' => Equipment::count(),
        ]);
    }

    public function create(): View
    {
        return view('module1.equipment.create', [
            'item' => new Equipment(['equipment_availability_status' => EquipmentAvailability::AVAILABLE]),
            'venues' => $this->venues(),
        ]);
    }

    public function store(EquipmentRequest $request): RedirectResponse
    {
        $units = (int) $request->validated('units');

        $created = DB::transaction(function () use ($request, $units) {
            return collect(range(1, $units))->map(fn () => $this->createUnit($request));
        });

        return $units === 1
            ? redirect()->route('m1.equipment.show', $created->first())->with('status', 'Equipment registered.')
            : redirect()->route('m1.equipment.index', ['q' => $request->validated('equipment_name')])
                ->with('status', "{$units} units registered, each with its own QR reference.");
    }

    public function show(Equipment $equipment): View
    {
        $equipment->load(['venue', 'registrar' => fn ($query) => $query->withTrashed()->select('user_id', 'full_name')]);

        return view('module1.equipment.show', [
            'item' => $equipment,
            'identifyUrl' => $this->qr->url($equipment),
            'qrSvg' => $this->qr->svg($equipment, 160),
            'urlProblem' => $this->qr->deploymentUrlProblem(),
        ]);
    }

    public function edit(Equipment $equipment): View|RedirectResponse
    {
        if ($equipment->equipment_availability_status === EquipmentAvailability::ON_LOAN) {
            return redirect()->route('m1.equipment.show', $equipment)
                ->withErrors(['form' => 'This item is on loan and cannot be edited until it is returned.']);
        }

        return view('module1.equipment.edit', ['item' => $equipment, 'venues' => $this->venues()]);
    }

    public function update(EquipmentRequest $request, Equipment $equipment): RedirectResponse
    {
        // Locked and re-checked, so a checkout recorded by Module 3 at the same moment is never overwritten.
        DB::transaction(function () use ($request, $equipment) {
            $current = $this->lockedForChange($equipment, 'edited');
            $current->update($request->equipment());
        });

        return redirect()->route('m1.equipment.show', $equipment)->with('status', 'Equipment updated.');
    }

    /** Logical deletion: the row stays so past borrowing records keep their equipment. */
    public function destroy(Equipment $equipment): RedirectResponse
    {
        DB::transaction(fn () => $this->lockedForChange($equipment, 'removed')->delete());

        return redirect()->route('m1.equipment.index')->with('status', "{$equipment->equipment_name} ({$equipment->equipment_QrCode}) was removed from the register.");
    }

    private function createUnit(EquipmentRequest $request): Equipment
    {
        // The reference is checked before use; the unique index settles the rare race between two registrations.
        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                return Equipment::create([
                    ...$request->equipment(),
                    'equipment_QrCode' => $this->qr->generate(),
                    'registered_by' => $request->user()->getKey(),
                ]);
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        throw ValidationException::withMessages(['form' => 'A unique QR reference could not be generated. Try again.']);
    }

    private function lockedForChange(Equipment $equipment, string $action): Equipment
    {
        $current = Equipment::whereKey($equipment->getKey())->lockForUpdate()->firstOrFail();

        $this->guardNotOnLoan($current, $action);

        return $current;
    }

    private function guardNotOnLoan(Equipment $equipment, string $action): void
    {
        if ($equipment->equipment_availability_status === EquipmentAvailability::ON_LOAN) {
            throw ValidationException::withMessages([
                'form' => "This item is on loan and cannot be {$action} until it is returned.",
            ]);
        }
    }

    private function venues()
    {
        return LabVenue::orderBy('venue_name')->get(['venue_id', 'venue_name', 'venue_location']);
    }
}
