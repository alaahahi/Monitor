<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/** Accounts are only created from the command line (`hub:user`): there is no sign-up page. */
class HubAuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function show(): View
    {
        return view('hub.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['email' => ['required', 'email'], 'password' => ['required', 'string']],
            ['email.required' => 'أدخل البريد الإلكتروني', 'email.email' => 'البريد الإلكتروني غير صحيح', 'password.required' => 'أدخل كلمة المرور']
        );

        $key = 'hub-login:'.mb_strtolower($data['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return back()->onlyInput('email')
                ->withErrors(['email' => 'محاولات كثيرة. جرّب بعد '.RateLimiter::availableIn($key).' ثانية.']);
        }

        if (! Auth::attempt($data)) {
            RateLimiter::hit($key, 60);

            return back()->onlyInput('email')->withErrors(['email' => 'البريد أو كلمة المرور غير صحيحة']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('hub.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
