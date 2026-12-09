<?php

namespace App\Http\Controllers\Module1\Verification;

use App\Http\Controllers\Controller;
use App\Models\BorrowingVerification;
use App\Services\Module1\VerificationSubmissions;
use App\Support\Search;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Borrowing verification review for Lab Technical Staff (Module 1).
 */
class VerificationReviewController extends Controller
{
    public function __construct(private readonly VerificationSubmissions $submissions) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(BorrowingVerification::STATUSES)],
            'q' => ['nullable', 'string', 'max:150'],
        ]);

        $status = $filters['status'] ?? BorrowingVerification::STATUS_PENDING;
        $search = trim($filters['q'] ?? '');
        $pattern = Search::contains($search);

        // The pending queue holds only submissions from students who can still use the system.
        $query = $status === BorrowingVerification::STATUS_PENDING
            ? VerificationSubmissions::awaitingReview()
            : BorrowingVerification::where('verification_status', $status);

        $verifications = $query
            ->with(['student' => fn ($student) => $student->withTrashed()->select('user_id', 'full_name', 'university_id', 'academic_program'), 'reviewer:user_id,full_name'])
            // Decided tabs list submissions from deleted accounts too, so search must find them as well.
            ->when($search !== '', fn ($query) => $query->whereHas('student', fn ($student) => $student->withTrashed()->where(fn ($match) => $match
                ->where('full_name', 'like', $pattern)
                ->orWhere('university_id', 'like', $pattern))))
            // The queue is oldest first; decided submissions show the latest decisions first.
            ->when($status === BorrowingVerification::STATUS_PENDING,
                fn ($query) => $query->oldest('submitted_at'),
                fn ($query) => $query->latest('reviewed_at'))
            ->paginate(20)
            ->withQueryString();

        return view('module1.verification.review-index', [
            'verifications' => $verifications,
            'filters' => ['status' => $status, 'q' => $search],
            // Each tab's count matches what that tab lists before a search.
            'counts' => $counts = VerificationSubmissions::statusCounts(),
            // Pending submissions left out of the queue because the account can no longer be reviewed.
            'unreviewable' => $status === BorrowingVerification::STATUS_PENDING
                ? BorrowingVerification::where('verification_status', BorrowingVerification::STATUS_PENDING)->count() - $counts[BorrowingVerification::STATUS_PENDING]
                : 0,
        ]);
    }

    public function show(BorrowingVerification $verification): View
    {
        $verification->load([
            'student' => fn ($query) => $query->withTrashed(),
            'reviewer:user_id,full_name',
        ]);

        return view('module1.verification.review-show', [
            'verification' => $verification,
            'blocker' => VerificationSubmissions::reviewBlocker($verification->student),
            'history' => BorrowingVerification::where('user_id', $verification->user_id)
                ->whereKeyNot($verification->getKey())
                ->with('reviewer:user_id,full_name')
                ->latest('submitted_at')
                ->get(),
        ]);
    }

    public function approve(Request $request, BorrowingVerification $verification): RedirectResponse
    {
        $remarks = $request->validate(['review_remarks' => ['nullable', 'string', 'max:1000']])['review_remarks'] ?? null;

        $this->submissions->approve($verification, $request->user(), $remarks);

        return redirect()->route('m1.verifications.show', $verification)->with('status', 'Verification approved. The student can now borrow equipment.');
    }

    public function reject(Request $request, BorrowingVerification $verification): RedirectResponse
    {
        $remarks = $request->validate(
            ['review_remarks' => ['required', 'string', 'max:1000']],
            ['review_remarks.required' => 'Tell the student why, so they know what to submit next time.'],
        )['review_remarks'];

        $this->submissions->reject($verification, $request->user(), $remarks);

        return redirect()->route('m1.verifications.show', $verification)->with('status', 'Verification not approved. The student can submit new documents.');
    }

    public function document(BorrowingVerification $verification, string $document): Response
    {
        return VerificationDocument::response($verification, $document);
    }
}
