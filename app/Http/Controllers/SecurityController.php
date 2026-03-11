<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendSmsCodeRequest;
use App\Http\Requests\VerifySmsCodeRequest;
use App\Models\SmsTwoFactorChallenge;
use App\Services\SmsSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;

class SecurityController extends Controller
{
    private const SETUP_SMS_CHALLENGE_KEY = 'security.sms_setup_challenge_id';

    public function edit(Request $request): View
    {
        return view('settings.security', [
            'user' => $request->user(),
        ]);
    }

    public function enableTotp(
        Request $request,
        EnableTwoFactorAuthentication $enableTwoFactorAuthentication,
        ConfirmTwoFactorAuthentication $confirmTwoFactorAuthentication
    ): RedirectResponse {
        $user = $request->user();

        if (! $user->two_factor_secret) {
            $enableTwoFactorAuthentication($user, true);

            return back()->with('status', 'TOTP berhasil diinisialisasi. Scan QR code lalu konfirmasi kode OTP.');
        }

        if ($user->hasEnabledTwoFactorAuthentication()) {
            return back()->with('status', 'TOTP sudah aktif.');
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        try {
            $confirmTwoFactorAuthentication($user, $validated['code']);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages([
                'code' => 'Kode TOTP tidak valid.',
            ]);
        }

        return back()->with('status', 'TOTP berhasil diaktifkan.');
    }

    public function disableTotp(
        Request $request,
        DisableTwoFactorAuthentication $disableTwoFactorAuthentication
    ): RedirectResponse {
        $disableTwoFactorAuthentication($request->user());

        return back()->with('status', 'TOTP berhasil dinonaktifkan.');
    }

    public function sendSmsCode(SendSmsCodeRequest $request, SmsSender $smsSender): RedirectResponse
    {
        $user = $request->user();
        $rateLimitKey = 'sms-setup-send:'.$user->id;

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);

            return back()->withErrors([
                'phone_number' => "Terlalu banyak permintaan OTP. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        RateLimiter::hit($rateLimitKey, 15 * 60);

        $user->forceFill([
            'phone_number' => $request->string('phone_number')->toString(),
            'phone_verified_at' => null,
            'sms_2fa_enabled' => false,
        ])->save();

        $challenge = $this->createSmsChallenge($user->id, $user->phone_number, $smsSender);

        if (! $challenge) {
            return back()->withErrors([
                'phone_number' => 'Gagal mengirim OTP SMS. Cek konfigurasi Twilio.',
            ]);
        }

        $request->session()->put(self::SETUP_SMS_CHALLENGE_KEY, $challenge->id);

        return back()->with('status', 'OTP verifikasi nomor HP telah dikirim.');
    }

    public function verifyPhone(VerifySmsCodeRequest $request): RedirectResponse
    {
        $challengeId = $request->session()->get(self::SETUP_SMS_CHALLENGE_KEY);
        /** @var SmsTwoFactorChallenge|null $challenge */
        $challenge = $request->user()
            ->smsTwoFactorChallenges()
            ->find($challengeId);

        if (! $challenge || $challenge->isConsumed() || $challenge->isExpired()) {
            throw ValidationException::withMessages([
                'code' => 'OTP tidak ditemukan atau sudah kedaluwarsa. Silakan kirim ulang.',
            ]);
        }

        if ($challenge->attempts >= 5) {
            throw ValidationException::withMessages([
                'code' => 'Batas percobaan OTP terlampaui. Kirim ulang OTP.',
            ]);
        }

        if (! Hash::check($request->string('code')->toString(), $challenge->code_hash)) {
            $challenge->increment('attempts');

            throw ValidationException::withMessages([
                'code' => 'OTP SMS tidak valid.',
            ]);
        }

        $challenge->forceFill([
            'consumed_at' => now(),
        ])->save();

        $request->user()->forceFill([
            'phone_verified_at' => now(),
        ])->save();

        $request->session()->forget(self::SETUP_SMS_CHALLENGE_KEY);

        return back()->with('status', 'Nomor HP berhasil diverifikasi.');
    }

    public function enableSms(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->phone_verified_at) {
            return back()->withErrors([
                'phone_number' => 'Verifikasi nomor HP terlebih dahulu.',
            ]);
        }

        $user->forceFill([
            'sms_2fa_enabled' => true,
        ])->save();

        return back()->with('status', 'SMS 2FA berhasil diaktifkan.');
    }

    public function disableSms(Request $request): RedirectResponse
    {
        $request->user()->forceFill([
            'sms_2fa_enabled' => false,
        ])->save();
        $request->session()->forget(self::SETUP_SMS_CHALLENGE_KEY);

        return back()->with('status', 'SMS 2FA berhasil dinonaktifkan.');
    }

    private function createSmsChallenge(int $userId, string $phoneNumber, SmsSender $smsSender): ?SmsTwoFactorChallenge
    {
        SmsTwoFactorChallenge::query()
            ->where('user_id', $userId)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $challenge = SmsTwoFactorChallenge::query()->create([
            'user_id' => $userId,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
        ]);

        $sent = $smsSender->sendMessage(
            $phoneNumber,
            "Kode verifikasi nomor ABC Blog: {$code}. Berlaku selama 5 menit."
        );

        if (! $sent) {
            $challenge->delete();

            return null;
        }

        return $challenge;
    }
}
