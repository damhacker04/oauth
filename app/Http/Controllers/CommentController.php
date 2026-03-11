<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;

class CommentController extends Controller
{
    public function store(StoreCommentRequest $request, Post $post): RedirectResponse
    {
        if (! $post->isPublished()) {
            abort(404);
        }

        $post->comments()->create([
            'user_id' => $request->user()->id,
            'content' => $request->string('content')->toString(),
            'status' => Comment::STATUS_PENDING,
        ]);

        return back()->with('status', 'Komentar berhasil dikirim dan menunggu moderasi.');
    }
}
