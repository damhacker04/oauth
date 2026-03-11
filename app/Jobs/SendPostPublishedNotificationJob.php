<?php

namespace App\Jobs;

use App\Mail\NewPostPublishedMail;
use App\Models\Post;
use App\Models\Subscriber;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendPostPublishedNotificationJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(public int $postId) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $post = Post::query()
            ->with('user')
            ->published()
            ->find($this->postId);

        if (! $post) {
            return;
        }

        Subscriber::query()
            ->where('status', Subscriber::STATUS_ACTIVE)
            ->orderBy('id')
            ->chunkById(200, function ($subscribers) use ($post) {
                foreach ($subscribers as $subscriber) {
                    Mail::to($subscriber->email)->send(
                        new NewPostPublishedMail($post, $subscriber->email)
                    );
                }
            });
    }
}
