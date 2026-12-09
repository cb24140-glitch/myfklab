<?php

namespace App\Http\Controllers\Module1\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Module1\Profile\UpdateProfileRequest;
use App\Models\User;
use App\Services\Module1\BorrowingEligibility;
use App\Services\Module1\ProfilePhotos;
use App\Support\PasswordLimit;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Profile management for every role (Module 1). Identity fields (name, University ID, email, role)
 * are changed only by System Administrators in User management; academic information only by
 * students themselves (or an administrator).
 */
class ProfileController extends Controller
{
    public function show(Request $request, BorrowingEligibility $eligibility): View
    {
        $user = $request->user();

        return view('module1.profile.show', [
            'user' => $user,
            'isStudent' => $user->role === User::ROLE_STUDENT,
            'eligibility' => $user->role === User::ROLE_STUDENT ? $eligibility->status($user) : null,
        ]);
    }

    /**
     * Saves the person's own details, with a new photo when one was chosen while editing. Everything
     * is validated first; then the details and the photo are saved together or not at all.
     */
    public function update(UpdateProfileRequest $request, ProfilePhotos $photos): RedirectResponse|JsonResponse
    {
        try {
            $photos->save($request->user(), $request->details(), $request->file('photo'));
        } catch (Throwable $exception) {
            report($exception);

            return $this->notSaved($request, 'Your changes could not be saved, so nothing was changed. Try again.');
        }

        session()->flash('status', $request->hasFile('photo') ? 'Your details and photo are saved.' : 'Your details are saved.');

        return $request->expectsJson()
            ? response()->json(['redirect' => route('m1.profile.show')])
            : redirect()->route('m1.profile.show');
    }

    public function password(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('password', [
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (PasswordLimit::exceeded($value)) {
                        $fail('Use a shorter password. Accented letters, symbols and emoji count as more than one character.');
                    }
                },
            ],
        ], [
            'current_password.current_password' => 'Your current password is incorrect.',
            'password.confirmed' => 'The new passwords do not match.',
        ]);

        $request->user()->forceFill(['password' => $validated['password']])->save();
        $request->session()->regenerate();

        return back()->with('status', 'Your password is changed.');
    }

    /** Changes the photo on its own, outside Edit profile. Details are not touched. */
    public function updatePhoto(Request $request, ProfilePhotos $photos): RedirectResponse
    {
        $request->validateWithBag('photo', ['photo' => ['required', ...ProfilePhotos::RULES]], ProfilePhotos::MESSAGES);

        try {
            $photos->save($request->user(), [], $request->file('photo'));
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['photo' => 'Your photo could not be saved, so your previous photo is unchanged. Try again.'], 'photo');
        }

        return back()->with('status', 'Your photo is updated.');
    }

    public function destroyPhoto(Request $request, ProfilePhotos $photos): RedirectResponse
    {
        try {
            $photos->remove($request->user());
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['photo' => 'Your photo could not be removed. Try again.'], 'photo');
        }

        return back()->with('status', 'Your photo is removed.');
    }

    /** Streams a profile photo to its owner, Lab Technical Staff and System Administrators only. */
    public function photo(Request $request, User $user): Response
    {
        abort_unless(ProfilePhotos::canView($request->user(), $user->getKey()), Response::HTTP_FORBIDDEN);

        abort_unless($user->profile_image && Storage::disk(ProfilePhotos::DISK)->exists($user->profile_image), Response::HTTP_NOT_FOUND);

        return Storage::disk(ProfilePhotos::DISK)->response($user->profile_image, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    /** A save that failed after validation: the form keeps what was typed and says nothing changed. */
    private function notSaved(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'errors' => ['form' => [$message]]], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return back()->withInput($request->except('photo'))->withErrors(['form' => $message], 'details');
    }
}
