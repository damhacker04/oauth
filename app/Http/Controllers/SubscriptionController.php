<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSubscriptionRequest;
use App\Mail\VerifySubscriptionMail;
use App\Models\Subscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function store(StoreSubscriptionRequest $request): RedirectResponse
    {
        $email = Str::lower($request->string('email')->toString());

        $subscriber = Subscriber::query()->firstOrNew([
            'email' => $email,
        ]);

        if ($subscriber->status === Subscriber::STATUS_ACTIVE) {
            return back()->with('status', 'Email sudah terdaftar sebagai subscriber aktif.');
        }

        $subscriber->forceFill([
            'status' => Subscriber::STATUS_PENDING,
            'verify_token' => Str::random(64),
            'verified_at' => null,
        ])->save();

        Mail::to($subscriber->email)->queue(new VerifySubscriptionMail($subscriber));

        return back()->with('status', 'Cek email Anda untuk verifikasi subscription.');
    }

    public function verify(string $token): View
    {
        $subscriber = Subscriber::query()
            ->where('verify_token', $token)
            ->firstOrFail();

        $subscriber->forceFill([
            'status' => Subscriber::STATUS_ACTIVE,
            'verified_at' => now(),
            'verify_token' => null,
        ])->save();

        return view('subscriptions.verified', [
            'subscriber' => $subscriber,
        ]);
    }

    public function unsubscribe(Request $request, string $email): View
    {
        if (! $request->hasValidSignature()) {
            abort(401);
        }

        $subscriber = Subscriber::query()
            ->where('email', Str::lower($email))
            ->firstOrFail();

        $subscriber->forceFill([
            'status' => Subscriber::STATUS_UNSUBSCRIBED,
        ])->save();

        return view('subscriptions.unsubscribed', [
            'subscriber' => $subscriber,
        ]);
    }
}
