<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Jobs\SendPostPublishedNotificationJob;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PostController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $query = Post::query()
            ->with('user')
            ->latest();

        if (! request()->user()->isAdmin()) {
            $query->where('user_id', request()->user()->id);
        }

        return view('posts.index', [
            'posts' => $query->paginate(12),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $this->authorize('create', Post::class);

        return view('posts.create', [
            'post' => new Post(),
            'existingCategories' => Category::query()->orderBy('name')->pluck('name')->all(),
            'existingTags' => Tag::query()->orderBy('name')->pluck('name')->all(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePostRequest $request): RedirectResponse
    {
        $this->authorize('create', Post::class);

        $post = Post::query()->create(
            $this->preparePostPayload($request->validated(), $request->user()->id)
        );

        $this->syncTaxonomies(
            $post,
            (string) data_get($request->validated(), 'categories', ''),
            (string) data_get($request->validated(), 'tags', '')
        );

        if ($post->isPublished()) {
            SendPostPublishedNotificationJob::dispatch($post->id);
            Artisan::call('seo:generate-sitemap');
        }

        return redirect()->route('posts.edit', $post)->with('status', 'Post berhasil dibuat.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Post $post): View
    {
        $this->authorize('view', $post);

        $post->load(['user', 'categories', 'tags']);

        return view('posts.show', [
            'post' => $post,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Post $post): View
    {
        $this->authorize('update', $post);

        $post->load(['categories', 'tags']);

        return view('posts.edit', [
            'post' => $post,
            'existingCategories' => Category::query()->orderBy('name')->pluck('name')->all(),
            'existingTags' => Tag::query()->orderBy('name')->pluck('name')->all(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        $this->authorize('update', $post);

        $wasPublished = $post->isPublished();

        $post->fill(
            $this->preparePostPayload($request->validated(), $post->user_id, $post)
        )->save();

        $this->syncTaxonomies(
            $post,
            (string) data_get($request->validated(), 'categories', ''),
            (string) data_get($request->validated(), 'tags', '')
        );

        if (! $wasPublished && $post->isPublished()) {
            SendPostPublishedNotificationJob::dispatch($post->id);
        }

        if ($post->isPublished()) {
            Artisan::call('seo:generate-sitemap');
        }

        return back()->with('status', 'Post berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Post $post): RedirectResponse
    {
        $this->authorize('delete', $post);

        $wasPublished = $post->isPublished();

        $post->delete();

        if ($wasPublished) {
            Artisan::call('seo:generate-sitemap');
        }

        return redirect()->route('posts.index')->with('status', 'Post berhasil dihapus.');
    }

    private function preparePostPayload(array $validated, int $userId, ?Post $post = null): array
    {
        $status = data_get($validated, 'status', Post::STATUS_DRAFT);
        $publishedAt = null;

        if ($status === Post::STATUS_PUBLISHED) {
            $publishedAt = data_get($validated, 'published_at') ?: $post?->published_at ?: now();
        }

        return [
            'user_id' => $userId,
            'title' => data_get($validated, 'title'),
            'slug' => $this->generateUniquePostSlug(data_get($validated, 'title'), $post),
            'excerpt' => data_get($validated, 'excerpt') ?: Str::limit(strip_tags((string) data_get($validated, 'content')), 250),
            'content' => data_get($validated, 'content'),
            'status' => $status,
            'meta_title' => data_get($validated, 'meta_title'),
            'meta_description' => data_get($validated, 'meta_description'),
            'focus_keyword' => data_get($validated, 'focus_keyword'),
            'published_at' => $publishedAt,
        ];
    }

    private function generateUniquePostSlug(string $title, ?Post $post = null): string
    {
        $baseSlug = Str::slug($title);
        $baseSlug = $baseSlug === '' ? Str::lower(Str::random(8)) : $baseSlug;
        $slug = $baseSlug;
        $counter = 2;

        while (
            Post::query()
                ->where('slug', $slug)
                ->when($post, fn ($query) => $query->where('id', '!=', $post->id))
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function syncTaxonomies(Post $post, string $categoriesCsv, string $tagsCsv): void
    {
        $categoryNames = collect(explode(',', $categoriesCsv))
            ->map(fn (string $name) => trim($name))
            ->filter()
            ->unique()
            ->values();

        $tagNames = collect(explode(',', $tagsCsv))
            ->map(fn (string $name) => trim($name))
            ->filter()
            ->unique()
            ->values();

        $categoryIds = $categoryNames->map(function (string $name) {
            return Category::query()->firstOrCreate(
                ['name' => $name],
                ['slug' => $this->generateUniqueTaxonomySlug(Category::class, $name)]
            )->id;
        });

        $tagIds = $tagNames->map(function (string $name) {
            return Tag::query()->firstOrCreate(
                ['name' => $name],
                ['slug' => $this->generateUniqueTaxonomySlug(Tag::class, $name)]
            )->id;
        });

        $post->categories()->sync($categoryIds->all());
        $post->tags()->sync($tagIds->all());
    }

    private function generateUniqueTaxonomySlug(string $modelClass, string $name): string
    {
        $baseSlug = Str::slug($name);
        $baseSlug = $baseSlug === '' ? Str::lower(Str::random(8)) : $baseSlug;
        $slug = $baseSlug;
        $counter = 2;

        while ($modelClass::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
