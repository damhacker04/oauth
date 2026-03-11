<?php

use App\Http\Controllers\Admin\CommentModerationController;
use App\Http\Controllers\Auth\LoginTwoFactorChallengeController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TagController;
use App\Models\Post;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('/', [BlogController::class, 'index'])->name('home');
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/categories/{slug}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('/tags/{slug}', [TagController::class, 'show'])->name('tags.show');
Route::get('/search', [SearchController::class, 'index'])->name('search');

Route::post('/subscribe', [SubscriptionController::class, 'store'])->name('subscriptions.store');
Route::get('/subscribe/verify/{token}', [SubscriptionController::class, 'verify'])->name('subscriptions.verify');
Route::get('/subscribe/unsubscribe/{email}', [SubscriptionController::class, 'unsubscribe'])
    ->middleware('signed')
    ->name('subscriptions.unsubscribe');

Route::get('/sitemap.xml', function () {
    if (! file_exists(public_path('sitemap.xml'))) {
        Artisan::call('seo:generate-sitemap');
    }

    return response()->file(public_path('sitemap.xml'), [
        'Content-Type' => 'application/xml',
    ]);
})->name('sitemap');

Route::get('/robots.txt', function () {
    $content = "User-agent: *\nAllow: /\nSitemap: ".url('/sitemap.xml');

    return response($content, 200, [
        'Content-Type' => 'text/plain',
    ]);
})->name('robots');

Route::middleware('guest')->group(function () {
    Route::get('/auth/google/redirect', [SocialAuthController::class, 'redirect'])->name('oauth.google.redirect');
    Route::get('/auth/google/callback', [SocialAuthController::class, 'callback'])->name('oauth.google.callback');

    Route::get('/login/2fa-challenge', [LoginTwoFactorChallengeController::class, 'create'])
        ->name('auth.2fa.challenge');
    Route::post('/login/2fa-challenge', [LoginTwoFactorChallengeController::class, 'store'])
        ->name('auth.2fa.verify');
    Route::post('/login/2fa-challenge/resend', [LoginTwoFactorChallengeController::class, 'resendSms'])
        ->name('auth.2fa.resend');
});

Route::get('/dashboard', function () {
    return view('dashboard', [
        'postsCount' => Post::query()->count(),
        'publishedPostsCount' => Post::query()->where('status', Post::STATUS_PUBLISHED)->count(),
    ]);
})->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/settings/security', [SecurityController::class, 'edit'])->name('security.edit');
    Route::post('/settings/2fa/totp/enable', [SecurityController::class, 'enableTotp'])->name('security.totp.enable');
    Route::delete('/settings/2fa/totp/disable', [SecurityController::class, 'disableTotp'])->name('security.totp.disable');
    Route::post('/settings/2fa/sms/send-code', [SecurityController::class, 'sendSmsCode'])->name('security.sms.send-code');
    Route::post('/settings/2fa/sms/verify-phone', [SecurityController::class, 'verifyPhone'])->name('security.sms.verify-phone');
    Route::post('/settings/2fa/sms/enable', [SecurityController::class, 'enableSms'])->name('security.sms.enable');
    Route::delete('/settings/2fa/sms/disable', [SecurityController::class, 'disableSms'])->name('security.sms.disable');

    Route::resource('/posts', PostController::class);
    Route::post('/posts/{post}/comments', [CommentController::class, 'store'])->name('comments.store');
});

Route::middleware(['auth', 'admin'])->prefix('/admin')->name('admin.')->group(function () {
    Route::get('/comments', [CommentModerationController::class, 'index'])->name('comments.index');
    Route::patch('/comments/{comment}/approve', [CommentModerationController::class, 'approve'])->name('comments.approve');
    Route::patch('/comments/{comment}/reject', [CommentModerationController::class, 'reject'])->name('comments.reject');
    Route::delete('/comments/{comment}', [CommentModerationController::class, 'destroy'])->name('comments.destroy');
});

require __DIR__.'/auth.php';
