<x-guest-layout>
    <h1 class="text-lg font-semibold text-gray-900">Two-Factor Challenge</h1>
    <p class="mt-2 text-sm text-gray-600">
        Masukkan kode verifikasi untuk melanjutkan login.
    </p>

    <form method="POST" action="{{ route('auth.2fa.verify') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <x-input-label for="method" :value="'Verification Method'" />
            <select id="method" name="method" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @if ($hasTotp)
                    <option value="totp" @selected(old('method') === 'totp')>TOTP Authenticator</option>
                    <option value="recovery" @selected(old('method') === 'recovery')>Recovery Code</option>
                @endif
                @if ($hasSms)
                    <option value="sms" @selected(old('method') === 'sms' || ! $hasTotp)>SMS OTP</option>
                @endif
            </select>
        </div>

        <div>
            <x-input-label for="code" :value="'Code'" />
            <x-text-input id="code" class="block mt-1 w-full" type="text" name="code" required autofocus />
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between gap-3">
            <x-primary-button>
                Verify and Login
            </x-primary-button>
            <a href="{{ route('login') }}" class="text-sm text-gray-600 hover:text-gray-900">Back to login</a>
        </div>
    </form>

    @if ($hasSms)
        <form method="POST" action="{{ route('auth.2fa.resend') }}" class="mt-4">
            @csrf
            <button type="submit" class="text-sm text-indigo-600 hover:text-indigo-500">
                Resend SMS OTP
            </button>
        </form>
    @endif
</x-guest-layout>
