<?php

namespace App\Http\Controllers\Module1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Module1\Auth\RegisterStudentRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('module1.auth.register');
    }

    public function store(RegisterStudentRequest $request): RedirectResponse
    {
        try {
            $student = User::create([
                ...$request->validated(),
                'role' => User::ROLE_STUDENT,
                'account_status' => User::STATUS_PENDING,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Two submissions can pass the unique rule at the same moment; the database constraint decides.
            throw ValidationException::withMessages([
                'form' => 'An account with this University ID or email already exists.',
            ]);
        }

        return redirect()->route('registration.pending')->with('pendingAccount', [
            'full_name' => $student->full_name,
            'university_id' => $student->university_id,
            'email' => $student->email,
        ]);
    }
}
