<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use Artesaos\SEOTools\Facades\SEOTools;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(): View
    {
        $posts = Post::query()
            ->published()
            ->with(['user', 'categories', 'tags'])
            ->latest('published_at')
            ->paginate(9);

        SEOTools::setTitle('Blog');
        SEOTools::setDescription('Baca posting terbaru dari ABC Blog.');
        SEOTools::setCanonical(route('blog.index'));

        return view('blog.index', [
            'posts' => $posts,
            'heading' => 'Posting Terbaru',
            'description' => 'Artikel terbaru yang dipublikasikan oleh para penulis.',
        ]);
    }

    public function show(string $slug): View
    {
        $post = Post::query()
            ->published()
            ->where('slug', $slug)
            ->with([
                'user',
                'categories',
                'tags',
                'comments' => fn ($query) => $query
                    ->where('status', Comment::STATUS_APPROVED)
                    ->with('user')
                    ->latest(),
            ])
            ->firstOrFail();

        $description = $post->meta_description ?: str($post->excerpt ?: strip_tags($post->content))
            ->squish()
            ->limit(155)
            ->toString();

        SEOTools::setTitle($post->meta_title ?: $post->title);
        SEOTools::setDescription($description);
        SEOTools::setCanonical(route('blog.show', $post->slug));

        if ($post->focus_keyword) {
            SEOTools::metatags()->setKeywords([$post->focus_keyword]);
        }

        return view('blog.show', [
            'post' => $post,
        ]);
    }
}
