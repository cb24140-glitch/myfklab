<?php

namespace App\Http\Controllers\Module1\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Services\Module1\VerificationSubmissions;
use App\Support\Search;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Live searches on the Lab Technical Staff dashboard (Module 1). Each searches every record its
 * section may list, not only the rows on the page, and returns ready-made rows to
 * resources/js/module1/live-search.js.
 */
class StaffDashboardSearchController extends Controller
{
    private const LIMIT = 20;

    /** Review queue: submissions awaiting review, by student name or student ID. */
    public function reviews(Request $request): JsonResponse
    {
        $term = $this->term($request);
        $pattern = Search::contains($term);

        $matches = VerificationSubmissions::awaitingReview()
            ->whereHas('student', fn ($student) => $student->where(fn ($match) => $match
                ->where('full_name', 'like', $pattern)
                ->orWhere('university_id', 'like', $pattern)));

        $total = $matches->count();

        return $this->results('module1.dashboard.review-results', $term, $total, $matches
            ->with('student:user_id,full_name,university_id,academic_program,profile_image')
            ->oldest('submitted_at')
            ->limit(self::LIMIT)
            ->get());
    }

    /** Latest registrations: the register, by equipment name, equipment ID, QR reference or lab. */
    public function registrations(Request $request): JsonResponse
    {
        $term = $this->term($request);
        $pattern = Search::contains($term);

        $matches = Equipment::query()->where(fn ($match) => $match
            ->where('equipment_name', 'like', $pattern)
            ->orWhere('equipment_QrCode', 'like', $pattern)
            ->orWhereHas('venue', fn ($venue) => $venue->where('venue_name', 'like', $pattern))
            ->when(ctype_digit($term), fn ($match) => $match->orWhere('equipment_id', $term)));

        $total = $matches->count();

        return $this->results('module1.dashboard.registration-results', $term, $total, $matches
            ->with(['venue:venue_id,venue_name', 'registrar' => fn ($query) => $query->withTrashed()->select('user_id', 'full_name', 'profile_image', 'deleted_at')])
            ->latest('equipment_id')
            ->limit(self::LIMIT)
            ->get());
    }

    private function term(Request $request): string
    {
        return trim($request->validate(['q' => ['required', 'string', 'max:150']])['q']);
    }

    private function results(string $view, string $term, int $total, Collection $rows): JsonResponse
    {
        return response()->json([
            'total' => $total,
            'html' => view($view, ['term' => $term, 'total' => $total, 'rows' => $rows])->render(),
        ]);
    }
}
