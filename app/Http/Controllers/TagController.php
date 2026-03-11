<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use Artesaos\SEOTools\Facades\SEOTools;
use Illuminate\View\View;

class TagController extends Controller
{
    public function show(string $slug): View
    {
        $tag = Tag::query()->where('slug', $slug)->firstOrFail();

        $posts = $tag->posts()
            ->published()
            ->with(['user', 'categories', 'tags'])
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        SEOTools::setTitle("Tag: {$tag->name}");
        SEOTools::setDescription("Daftar artikel dengan tag {$tag->name}.");
        SEOTools::setCanonical(route('tags.show', $tag->slug));

        return view('blog.index', [
            'posts' => $posts,
            'heading' => "Tag: {$tag->name}",
            'description' => "Hasil filter artikel berdasarkan tag {$tag->name}.",
        ]);
    }
}
