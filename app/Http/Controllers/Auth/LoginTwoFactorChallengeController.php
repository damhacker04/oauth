<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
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
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

class LoginTwoFactorChallengeController extends Controller
{
    private const SESSION_KEY = 'auth.pending_2fa';
    private const SMS_CHALLENGE_KEY = 'auth.pending_2fa_sms_challenge_id';

    public function create(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUserFromSession($request);

        if (! $user) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge', [
            'user' => $user,
            'hasTotp' => $user->hasEnabledTwoFactorAuthentication(),
            'hasSms' => $user->hasSmsTwoFactorEnabled(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->pendingUserFromSession($request);

        if (! $user) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'method' => ['required', 'in:totp,sms,recovery'],
            'code' => ['required', 'string', 'max:32'],
        ]);

        if ($validated['method'] === 'totp') {
            $this->verifyTotpCode($user, $validated['code']);
        }

        if ($validated['method'] === 'recovery') {
            $this->verifyRecoveryCode($user, $validated['code']);
        }

        if ($validated['method'] === 'sms') {
            $this->verifySmsCode($request, $user, $validated['code']);
        }

        Auth::login($user, (bool) data_get($request->session()->get(self::SESSION_KEY), 'remember', false));
        RateLimiter::clear('sms-login-send:'.$user->id);

        $request->session()->forget([
            self::SESSION_KEY,
            self::SMS_CHALLENGE_KEY,
        ]);

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function resendSms(Request $request, SmsSender $smsSender): RedirectResponse
    {
        $user = $this->pendingUserFromSession($request);

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->hasSmsTwoFactorEnabled()) {
            return back()->withErrors([
                'code' => 'SMS 2FA belum aktif di akun ini.',
            ]);
        }

        $rateLimitKey = 'sms-login-send:'.$user->id;

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);

            return back()->withErrors([
                'code' => "Terlalu banyak permintaan OTP SMS. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        RateLimiter::hit($rateLimitKey, 15 * 60);

        $challenge = $this->createSmsChallenge($user, $smsSender);

        if (! $challenge) {
            return back()->withErrors([
                'code' => 'Gagal mengirim OTP SMS. Coba lagi beberapa saat.',
            ]);
        }

        $request->session()->put(self::SMS_CHALLENGE_KEY, $challenge->id);

        return back()->with('status', 'OTP SMS baru telah dikirim.');
    }

    private function pendingUserFromSession(Request $request): ?User
    {
        $userId = data_get($request->session()->get(self::SESSION_KEY), 'user_id');

        if (! $userId) {
            return null;
        }

        return User::query()->find($userId);
    }

    private function verifyTotpCode(User $user, string $code): void
    {
        if (! $user->hasEnabledTwoFactorAuthentication()) {
            throw ValidationException::withMessages([
                'code' => 'TOTP belum aktif di akun ini.',
            ]);
        }

        $isValid = app(TwoFactorAuthenticationProvider::class)->verify(
            Fortify::currentEncrypter()->decrypt($user->two_factor_secret),
            $code
        );

        if (! $isValid) {
            throw ValidationException::withMessages([
                'code' => 'Kode TOTP tidak valid.',
            ]);
        }
    }

    private function verifyRecoveryCode(User $user, string $code): void
    {
        if (! $user->hasEnabledTwoFactorAuthentication()) {
            throw ValidationException::withMessages([
                'code' => 'Recovery code tidak tersedia untuk akun ini.',
            ]);
        }

        if (! in_array($code, $user->recoveryCodes(), true)) {
            throw ValidationException::withMessages([
                'code' => 'Recovery code tidak valid.',
            ]);
        }

        $user->replaceRecoveryCode($code);
    }

    private function verifySmsCode(Request $request, User $user, string $code): void
    {
        if (! $user->hasSmsTwoFactorEnabled()) {
            throw ValidationException::withMessages([
                'code' => 'SMS 2FA belum aktif di akun ini.',
            ]);
        }

        $challengeId = $request->session()->get(self::SMS_CHALLENGE_KEY);

        /** @var SmsTwoFactorChallenge|null $challenge */
        $challenge = $user->smsTwoFactorChallenges()->find($challengeId);

        if (! $challenge || $challenge->isConsumed() || $challenge->isExpired()) {
            throw ValidationException::withMessages([
                'code' => 'OTP SMS tidak ditemukan atau sudah kedaluwarsa. Kirim ulang OTP.',
            ]);
        }

        if ($challenge->attempts >= 5) {
            throw ValidationException::withMessages([
                'code' => 'Batas percobaan OTP SMS terlampaui. Kirim ulang OTP.',
            ]);
        }

        if (! Hash::check($code, $challenge->code_hash)) {
            $challenge->increment('attempts');

            throw ValidationException::withMessages([
                'code' => 'OTP SMS tidak valid.',
            ]);
        }

        $challenge->forceFill([
            'consumed_at' => now(),
        ])->save();
    }

    private function createSmsChallenge(User $user, SmsSender $smsSender): ?SmsTwoFactorChallenge
    {
        $user->smsTwoFactorChallenges()
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $challenge = $user->smsTwoFactorChallenges()->create([
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
        ]);

        $sent = $smsSender->sendMessage(
            $user->phone_number,
            "Kode OTP login Anda adalah {$code}. Berlaku selama 5 menit."
        );

        if (! $sent) {
            $challenge->delete();

            return null;
        }

        return $challenge;
    }
}
