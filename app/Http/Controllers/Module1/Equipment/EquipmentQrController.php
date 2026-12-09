<?php

namespace App\Http\Controllers\Module1\Equipment;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\User;
use App\Services\Module1\EquipmentQr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Equipment QR identification (Module 1). A label encodes the identification URL, so scanning it
 * with any camera opens the item; staff can also type a reference on the lookup page.
 */
class EquipmentQrController extends Controller
{
    public function __construct(private readonly EquipmentQr $qr) {}

    /** Lab Technical Staff: look up an item by the reference printed under its label. */
    public function lookup(Request $request): View|RedirectResponse
    {
        $code = $request->validate(['code' => ['nullable', 'string', 'max:255']])['code'] ?? null;

        if ($code === null) {
            return view('module1.equipment.lookup', ['code' => null, 'notFound' => false]);
        }

        $item = $this->qr->find($code, withTrashed: true);

        if ($item) {
            return redirect()->route('m1.equipment.identify', ['reference' => $item->equipment_QrCode]);
        }

        return view('module1.equipment.lookup', ['code' => $this->qr->normalise($code), 'notFound' => true]);
    }

    /**
     * Lab Technical Staff: a printable label for one unit. Removed items have no label: route
     * binding leaves out deleted equipment, so their address is a 404.
     */
    public function label(Equipment $equipment): View
    {
        $equipment->load('venue');

        return view('module1.equipment.label', [
            'item' => $equipment,
            'url' => $this->qr->url($equipment),
            'svg' => $this->qr->svg($equipment),
            'urlProblem' => $this->qr->deploymentUrlProblem(),
        ]);
    }

    /**
     * Any signed-in role: what a scanned label shows. Removed items say so instead of looking
     * available; unknown references get a not-found page.
     */
    public function identify(Request $request, string $reference): Response|View
    {
        $item = $this->qr->find($reference, withTrashed: true)?->load('venue');

        if (! $item) {
            return response()->view('module1.equipment.identify-missing', [
                'reference' => $this->qr->normalise($reference),
                'canLookUp' => $request->user()->role === User::ROLE_LAB_TECHNICAL_STAFF,
            ], Response::HTTP_NOT_FOUND);
        }

        return view('module1.equipment.identify', [
            'item' => $item,
            'canManage' => $request->user()->role === User::ROLE_LAB_TECHNICAL_STAFF,
        ]);
    }
}
