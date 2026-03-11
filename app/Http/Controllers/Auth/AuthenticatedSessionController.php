<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\SmsTwoFactorChallenge;
use App\Models\User;
use App\Services\SmsSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    private const SESSION_KEY = 'auth.pending_2fa';
    private const SMS_CHALLENGE_KEY = 'auth.pending_2fa_sms_challenge_id';

    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, SmsSender $smsSender): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        $user = User::query()->where('email', $request->string('email')->toString())->first();

        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password)) {
            RateLimiter::hit($request->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($request->throttleKey());

        if ($user->requiresTwoFactorLogin()) {
            $request->session()->put(self::SESSION_KEY, [
                'user_id' => $user->id,
                'remember' => $request->boolean('remember'),
            ]);

            if ($user->hasSmsTwoFactorEnabled()) {
                $rateLimitKey = 'sms-login-send:'.$user->id;

                if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
                    $seconds = RateLimiter::availableIn($rateLimitKey);

                    $request->session()->forget([
                        self::SESSION_KEY,
                        self::SMS_CHALLENGE_KEY,
                    ]);

                    return back()->withErrors([
                        'email' => "Terlalu banyak OTP SMS terkirim. Coba lagi dalam {$seconds} detik.",
                    ]);
                }

                RateLimiter::hit($rateLimitKey, 15 * 60);

                $challenge = $this->createSmsChallenge($user, $smsSender);

                if (! $challenge) {
                    $request->session()->forget([
                        self::SESSION_KEY,
                        self::SMS_CHALLENGE_KEY,
                    ]);

                    return back()->withErrors([
                        'email' => 'Gagal mengirim OTP SMS. Coba lagi atau gunakan TOTP.',
                    ]);
                }

                $request->session()->put(self::SMS_CHALLENGE_KEY, $challenge->id);
            }

            return redirect()->route('auth.2fa.challenge');
        }

        Auth::login($user, $request->boolean('remember'));

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function createSmsChallenge(User $user, SmsSender $smsSender): ?SmsTwoFactorChallenge
    {
        $user->smsTwoFactorChallenges()
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $challenge = $user->smsTwoFactorChallenges()->create([
            'code_hash' => Hash::make($plainCode),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
        ]);

        $sent = $smsSender->sendMessage(
            $user->phone_number,
            "Kode OTP login Anda adalah {$plainCode}. Berlaku selama 5 menit."
        );

        if (! $sent) {
            $challenge->delete();

            return null;
        }

        return $challenge;
    }
}
