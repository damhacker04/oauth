<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('login')->withErrors([
                'email' => 'Google OAuth gagal diproses. Silakan coba lagi.',
            ]);
        }

        $account = SocialAccount::query()
            ->where('provider', 'google')
            ->where('provider_user_id', $googleUser->id)
            ->with('user')
            ->first();

        if ($account && $account->user) {
            Auth::login($account->user, true);
            request()->session()->regenerate();

            return redirect()->intended(route('dashboard', absolute: false));
        }

        $email = $googleUser->getEmail() ?: sprintf('%s@google.oauth.local', $googleUser->id);

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $googleUser->getName() ?: 'Google User',
                'password' => Hash::make(Str::random(40)),
                'email_verified_at' => now(),
            ]
        );

        if ($googleUser->getName() && $user->name !== $googleUser->getName()) {
            $user->forceFill([
                'name' => $googleUser->getName(),
            ])->save();
        }

        SocialAccount::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'provider' => 'google',
            ],
            [
                'provider_user_id' => $googleUser->id,
                'provider_email' => $googleUser->getEmail(),
                'avatar' => $googleUser->getAvatar(),
            ]
        );

        Auth::login($user, true);
        request()->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
