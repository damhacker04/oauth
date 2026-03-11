<!DOCTYPE html>
<html lang="en">
    <body style="font-family: Arial, sans-serif; color: #1f2937;">
        <h2>Posting Baru di ABC Blog</h2>
        <p>Ada artikel baru yang baru saja dipublikasikan:</p>

        <h3>{{ $post->title }}</h3>
        <p>{{ $post->excerpt }}</p>

        <p style="margin: 24px 0;">
            <a
                href="{{ route('blog.show', $post->slug) }}"
                style="background:#111827;color:#fff;text-decoration:none;padding:10px 16px;border-radius:6px;display:inline-block;"
            >
                Baca Artikel
            </a>
        </p>

        <p style="font-size: 12px; color: #6b7280;">
            Tidak ingin menerima email seperti ini?
            <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('subscriptions.unsubscribe', now()->addDays(30), ['email' => $recipientEmail]) }}">
                Unsubscribe
            </a>
        </p>
    </body>
</html>
