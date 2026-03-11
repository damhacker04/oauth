<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Security Settings
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900">TOTP Authenticator</h3>
                <p class="mt-1 text-sm text-gray-600">
                    Aktifkan OTP berbasis authenticator app (Google Authenticator, Authy, dll).
                </p>

                @if (! $user->two_factor_secret)
                    <form method="POST" action="{{ route('security.totp.enable') }}" class="mt-4">
                        @csrf
                        <x-primary-button>Generate TOTP Secret</x-primary-button>
                    </form>
                @else
                    <div class="mt-4 space-y-4">
                        <div class="rounded-md border border-gray-200 p-4">
                            <p class="text-sm font-medium text-gray-700 mb-2">Scan QR Code</p>
                            <div class="inline-block bg-gray-50 p-3 rounded-md">
                                {!! $user->twoFactorQrCodeSvg() !!}
                            </div>
                        </div>

                        @if (! $user->hasEnabledTwoFactorAuthentication())
                            <form method="POST" action="{{ route('security.totp.enable') }}" class="space-y-3">
                                @csrf
                                <div>
                                    <x-input-label for="code" :value="'Confirm OTP Code'" />
                                    <x-text-input id="code" name="code" type="text" class="mt-1 block w-full max-w-xs" placeholder="6 digit code" required />
                                </div>
                                <x-primary-button>Confirm and Enable TOTP</x-primary-button>
                            </form>
                        @else
                            <p class="text-sm text-green-700">TOTP aktif sejak {{ $user->two_factor_confirmed_at?->format('d M Y H:i') }}.</p>
                        @endif

                        @if ($user->hasEnabledTwoFactorAuthentication())
                            <div class="rounded-md border border-gray-200 p-4">
                                <p class="text-sm font-medium text-gray-700 mb-2">Recovery Codes</p>
                                <ul class="grid gap-2 sm:grid-cols-2 text-sm text-gray-600">
                                    @foreach ($user->recoveryCodes() as $recoveryCode)
                                        <li class="rounded bg-gray-50 px-2 py-1 font-mono">{{ $recoveryCode }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('security.totp.disable') }}">
                            @csrf
                            @method('DELETE')
                            <x-danger-button>Disable TOTP</x-danger-button>
                        </form>
                    </div>
                @endif
            </div>

            <div class="bg-white shadow sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900">SMS Two-Factor Authentication</h3>
                <p class="mt-1 text-sm text-gray-600">
                    Verifikasi nomor HP lalu aktifkan OTP SMS. Batas OTP: 5 menit, maksimum 5 percobaan.
                </p>

                <form method="POST" action="{{ route('security.sms.send-code') }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <x-input-label for="phone_number" :value="'Phone Number (E.164 format)'" />
                        <x-text-input
                            id="phone_number"
                            name="phone_number"
                            type="text"
                            class="mt-1 block w-full max-w-md"
                            :value="old('phone_number', $user->phone_number)"
                            placeholder="+6281234567890"
                            required
                        />
                    </div>
                    <x-primary-button>Send Verification OTP</x-primary-button>
                </form>

                <form method="POST" action="{{ route('security.sms.verify-phone') }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <x-input-label for="sms_code" :value="'OTP Code'" />
                        <x-text-input id="sms_code" name="code" type="text" class="mt-1 block w-full max-w-xs" placeholder="6 digit code" required />
                    </div>
                    <x-primary-button>Verify Phone Number</x-primary-button>
                </form>

                <div class="mt-4 text-sm text-gray-600">
                    @if ($user->phone_verified_at)
                        <p>Nomor terverifikasi pada {{ $user->phone_verified_at->format('d M Y H:i') }}.</p>
                    @else
                        <p>Nomor belum terverifikasi.</p>
                    @endif
                </div>

                <div class="mt-4 flex flex-wrap gap-3">
                    <form method="POST" action="{{ route('security.sms.enable') }}">
                        @csrf
                        <x-primary-button>Enable SMS 2FA</x-primary-button>
                    </form>

                    @if ($user->sms_2fa_enabled)
                        <form method="POST" action="{{ route('security.sms.disable') }}">
                            @csrf
                            @method('DELETE')
                            <x-danger-button>Disable SMS 2FA</x-danger-button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
