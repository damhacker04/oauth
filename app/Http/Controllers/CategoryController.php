<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Artesaos\SEOTools\Facades\SEOTools;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function show(string $slug): View
    {
        $category = Category::query()->where('slug', $slug)->firstOrFail();

        $posts = $category->posts()
            ->published()
            ->with(['user', 'categories', 'tags'])
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        SEOTools::setTitle("Kategori: {$category->name}");
        SEOTools::setDescription("Daftar artikel dalam kategori {$category->name}.");
        SEOTools::setCanonical(route('categories.show', $category->slug));

        return view('blog.index', [
            'posts' => $posts,
            'heading' => "Kategori: {$category->name}",
            'description' => "Hasil filter artikel berdasarkan kategori {$category->name}.",
        ]);
    }
}
