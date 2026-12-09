<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\User;
use App\Services\Module1\BorrowingEligibility;
use App\Services\Module1\VerificationSubmissions;
use App\Support\HomeRoute;
use App\Support\Navigation;
use App\Support\Workspace\DashboardSection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * The landing page of each role's workspace. Module 1 content comes first; other modules add
 * their own sections through config/workspace.php. Every figure comes from current records.
 */
class DashboardController extends Controller
{
    private const LIST_SIZE = 6;

    public function home(Request $request): RedirectResponse
    {
        return redirect(HomeRoute::for($request->user()));
    }

    public function admin(Request $request): View
    {
        $pending = User::where('account_status', User::STATUS_PENDING);

        return view('workspace.dashboard.admin', [
            'pending' => (clone $pending)->oldest('created_at')->limit(self::LIST_SIZE)->get(),
            'pendingCount' => $pending->count(),
            'accounts' => User::query()
                ->selectRaw('role, account_status, count(*) as total')
                ->groupBy('role', 'account_status')
                ->get(),
            'decisions' => User::whereNotNull('verified_at')
                ->with('verifier:user_id,full_name')
                ->latest('verified_at')
                ->limit(self::LIST_SIZE)
                ->get(),
            'links' => [
                'users' => Navigation::url(User::ROLE_SYSTEM_ADMINISTRATOR, 'users'),
                'pending' => Route::has('m1.users.index') ? route('m1.users.index', ['status' => User::STATUS_PENDING]) : null,
                'create' => Route::has('m1.users.create') ? route('m1.users.create') : null,
                'profile' => Navigation::url(User::ROLE_SYSTEM_ADMINISTRATOR, 'profile'),
                'review' => Route::has('m1.users.show'),
            ],
            'sections' => $this->sections($request->user()),
        ]);
    }

    /**
     * Module 1 reports for Lab Technical Staff, from single-table aggregates and JOIN queries.
     * Borrowing analytics belong to Module 3 and are added as its own dashboard section.
     */
    public function staff(Request $request): View
    {
        $pending = VerificationSubmissions::awaitingReview();

        return view('workspace.dashboard.staff', [
            'queue' => (clone $pending)
                ->with('student:user_id,full_name,university_id,academic_program,profile_image')
                ->oldest('submitted_at')
                ->limit(self::LIST_SIZE)
                ->get(),
            'queueCount' => $pending->count(),
            'waitingOverThreeDays' => (clone $pending)->where('submitted_at', '<', now()->subDays(3))->count(),

            // Single-table aggregates
            'availability' => Equipment::query()
                ->selectRaw('equipment_availability_status, count(*) as total')
                ->groupBy('equipment_availability_status')
                ->orderByDesc('total')
                ->get(),
            // Same counts as the review page tabs, so "Pending" matches the queue above.
            'verificationSummary' => VerificationSubmissions::statusCounts(),

            // JOIN queries: equipment per lab (LabVenue) and registrations per staff member (User)
            'labs' => DB::table('Equipment')
                ->join('LabVenue', 'LabVenue.venue_id', '=', 'Equipment.venue_id')
                ->whereNull('Equipment.deleted_at')
                ->selectRaw('LabVenue.venue_name as venue_name, count(*) as total')
                ->groupBy('LabVenue.venue_id', 'LabVenue.venue_name')
                ->orderByDesc('total')
                ->limit(5)
                ->get(),
            'registrations' => DB::table('Equipment')
                ->join('User', 'User.user_id', '=', 'Equipment.registered_by')
                ->whereNull('Equipment.deleted_at')
                ->selectRaw('User.user_id as user_id, User.full_name as full_name, User.profile_image as profile_image, User.deleted_at as deleted_at, count(*) as total')
                ->groupBy('User.user_id', 'User.full_name', 'User.profile_image', 'User.deleted_at')
                ->orderByDesc('total')
                ->limit(5)
                ->get(),

            // Equipment has no registration timestamp, so the newest records are the highest IDs.
            'latest' => Equipment::with(['venue:venue_id,venue_name', 'registrar' => fn ($query) => $query->withTrashed()->select('user_id', 'full_name', 'profile_image', 'deleted_at')])
                ->latest('equipment_id')
                ->limit(5)
                ->get(),
            'links' => [
                'equipment' => Navigation::url(User::ROLE_LAB_TECHNICAL_STAFF, 'equipment'),
                'register' => Route::has('m1.equipment.create') ? route('m1.equipment.create') : null,
                'qr-lookup' => Navigation::url(User::ROLE_LAB_TECHNICAL_STAFF, 'qr-lookup'),
                'verifications' => Navigation::url(User::ROLE_LAB_TECHNICAL_STAFF, 'verifications'),
                'review' => Route::has('m1.verifications.show'),
                'item' => Route::has('m1.equipment.show'),
            ],
            'sections' => $this->sections($request->user()),
        ]);
    }

    public function student(Request $request, BorrowingEligibility $eligibility): View
    {
        $student = $request->user();

        return view('workspace.dashboard.student', [
            'student' => $student,
            // The same verdict Module 3 uses before it accepts a borrowing request.
            'eligibility' => $eligibility->status($student),
            'verifications' => $student->borrowingVerifications()
                ->with(['reviewer' => fn ($query) => $query->withTrashed()->select('user_id', 'full_name')])
                // Same order as BorrowingEligibility::latest(), so the headline and the newest row agree.
                ->latest('submitted_at')
                ->latest('verification_id')
                ->limit(5)
                ->get(),
            'links' => [
                'verification' => Navigation::url(User::ROLE_STUDENT, 'verification'),
                'profile' => Navigation::url(User::ROLE_STUDENT, 'profile'),
            ],
            'sections' => $this->sections($student),
        ]);
    }

    /** @return list<array{view: string, data: array}> */
    private function sections(User $user): array
    {
        return collect(config("workspace.dashboard_sections.{$user->role}", []))
            ->map(fn (string $class): DashboardSection => app($class))
            ->map(fn (DashboardSection $section): array => ['view' => $section->view(), 'data' => $section->data($user)])
            ->values()
            ->all();
    }
}
