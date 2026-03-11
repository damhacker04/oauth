<!DOCTYPE html>
<html lang="en">
    <body style="font-family: Arial, sans-serif; color: #1f2937;">
        <h2>Konfirmasi Subscription ABC Blog</h2>
        <p>Halo,</p>
        <p>Terima kasih sudah mendaftar newsletter ABC Blog. Klik tombol berikut untuk mengaktifkan subscription Anda:</p>

        <p style="margin: 24px 0;">
            <a
                href="{{ route('subscriptions.verify', $subscriber->verify_token) }}"
                style="background:#111827;color:#fff;text-decoration:none;padding:10px 16px;border-radius:6px;display:inline-block;"
            >
                Verify Subscription
            </a>
        </p>

        <p>Jika Anda tidak merasa mendaftar, email ini dapat diabaikan.</p>
        <p>Terima kasih.</p>
    </body>
</html>
