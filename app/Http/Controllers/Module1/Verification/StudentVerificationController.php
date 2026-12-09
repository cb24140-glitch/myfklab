<?php

namespace App\Http\Controllers\Module1\Verification;

use App\Http\Controllers\Controller;
use App\Models\BorrowingVerification;
use App\Services\Module1\BorrowingEligibility;
use App\Services\Module1\VerificationSubmissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * A student's own borrowing verification (Module 1): submit documents, follow the review, see history.
 */
class StudentVerificationController extends Controller
{
    public function __construct(private readonly VerificationSubmissions $submissions) {}

    public function index(Request $request, BorrowingEligibility $eligibility): View
    {
        $student = $request->user();

        return view('module1.verification.student', [
            'submissions' => $student->borrowingVerifications()
                ->with('reviewer:user_id,full_name')
                ->latest('submitted_at')
                ->latest('verification_id')
                ->get(),
            'canSubmit' => $this->submissions->canSubmit($student),
            'eligibility' => $eligibility->status($student),
            'eligibilityMessage' => $eligibility->message($student),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $file = ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];

        $request->validate([
            'student_id_document' => $file,
            'course_enrollment_document' => $file,
        ], [
            '*.required' => 'Choose a file to upload.',
            '*.mimes' => 'Upload a PDF, JPG or PNG file.',
            '*.max' => 'Upload a file of 5 MB or less.',
            '*.uploaded' => 'The file could not be uploaded. Try a file of 5 MB or less.',
        ], [
            'student_id_document' => 'student ID card',
            'course_enrollment_document' => 'course enrolment slip',
        ]);

        $this->submissions->submit(
            $request->user(),
            $request->file('student_id_document'),
            $request->file('course_enrollment_document'),
        );

        return redirect()->route('m1.verification.index')->with('status', 'Your documents are submitted for review.');
    }

    public function document(Request $request, BorrowingVerification $verification, string $document): Response
    {
        abort_unless((int) $verification->user_id === (int) $request->user()->getKey(), Response::HTTP_NOT_FOUND);

        return VerificationDocument::response($verification, $document);
    }
}
