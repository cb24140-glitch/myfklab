<?php

namespace App\Http\Controllers\Module1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Module1\Auth\LoginRequest;
use App\Models\User;
use App\Support\AccountAccess;
use App\Support\HomeRoute;
use App\Support\SignOut;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('module1.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $user = $request->authenticatedUser();

        if ($user->account_status === User::STATUS_PENDING) {
            return redirect()->route('registration.pending')->with('pendingAccount', [
                'full_name' => $user->full_name,
                'university_id' => $user->university_id,
                'email' => $user->email,
            ]);
        }

        if ($user->account_status !== User::STATUS_APPROVED) {
            return back()->onlyInput('identifier')->withErrors([
                'form' => 'This account was not approved. Contact a System Administrator if you think this is a mistake.',
            ]);
        }

        if (! AccountAccess::hasKnownRole($user)) {
            return back()->onlyInput('identifier')->withErrors([
                'form' => 'This account cannot be used. Contact a System Administrator for help.',
            ]);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->to(HomeRoute::afterSignIn($request, $user));
    }

    public function destroy(Request $request): RedirectResponse
    {
        SignOut::end($request);

        return redirect()->route('login')->with('status', 'You have signed out.');
    }
}
