<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Artesaos\SEOTools\Facades\SEOTools;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $keyword = trim((string) $request->query('q', ''));

        $postsQuery = Post::query()
            ->published()
            ->with(['user', 'categories', 'tags']);

        if ($keyword !== '') {
            if (DB::getDriverName() === 'mysql') {
                $postsQuery
                    ->select('posts.*')
                    ->selectRaw(
                        'MATCH(title, excerpt, content) AGAINST (? IN NATURAL LANGUAGE MODE) as relevance_score',
                        [$keyword]
                    )
                    ->whereRaw('MATCH(title, excerpt, content) AGAINST (? IN NATURAL LANGUAGE MODE)', [$keyword])
                    ->orderByDesc('relevance_score');
            } else {
                $postsQuery->where(function ($query) use ($keyword) {
                    $query->where('title', 'like', "%{$keyword}%")
                        ->orWhere('excerpt', 'like', "%{$keyword}%")
                        ->orWhere('content', 'like', "%{$keyword}%");
                });
            }
        }

        $posts = $postsQuery
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        SEOTools::setTitle($keyword !== '' ? "Pencarian: {$keyword}" : 'Pencarian Artikel');
        SEOTools::setDescription('Temukan artikel berdasarkan kata kunci.');
        SEOTools::setCanonical(route('search', ['q' => $keyword]));

        return view('blog.search', [
            'posts' => $posts,
            'keyword' => $keyword,
        ]);
    }
}
