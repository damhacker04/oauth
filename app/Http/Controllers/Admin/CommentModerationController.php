<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommentModerationController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', Comment::STATUS_PENDING);
        $allowedStatuses = [
            Comment::STATUS_PENDING,
            Comment::STATUS_APPROVED,
            Comment::STATUS_REJECTED,
        ];

        if (! in_array($status, $allowedStatuses, true)) {
            $status = Comment::STATUS_PENDING;
        }

        $comments = Comment::query()
            ->where('status', $status)
            ->with(['post', 'user'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.comments.index', [
            'comments' => $comments,
            'statusFilter' => $status,
        ]);
    }

    public function approve(Comment $comment): RedirectResponse
    {
        $comment->forceFill([
            'status' => Comment::STATUS_APPROVED,
        ])->save();

        return back()->with('status', 'Komentar disetujui.');
    }

    public function reject(Comment $comment): RedirectResponse
    {
        $comment->forceFill([
            'status' => Comment::STATUS_REJECTED,
        ])->save();

        return back()->with('status', 'Komentar ditolak.');
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        $comment->delete();

        return back()->with('status', 'Komentar dihapus.');
    }
}
