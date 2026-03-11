@php
    $selectedCategories = old('categories', $post->relationLoaded('categories') ? $post->categories->pluck('name')->implode(', ') : '');
    $selectedTags = old('tags', $post->relationLoaded('tags') ? $post->tags->pluck('name')->implode(', ') : '');
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div>
        <x-input-label for="title" :value="'Title'" />
        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title', $post->title)" required />
    </div>

    <div>
        <x-input-label for="excerpt" :value="'Excerpt'" />
        <textarea id="excerpt" name="excerpt" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('excerpt', $post->excerpt) }}</textarea>
    </div>

    <div>
        <x-input-label for="content" :value="'Content'" />
        <textarea id="content" name="content" rows="12" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>{{ old('content', $post->content) }}</textarea>
    </div>

    <div class="grid gap-5 md:grid-cols-2">
        <div>
            <x-input-label for="status" :value="'Status'" />
            <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="draft" @selected(old('status', $post->status ?: 'draft') === 'draft')>Draft</option>
                <option value="published" @selected(old('status', $post->status) === 'published')>Published</option>
            </select>
        </div>

        <div>
            <x-input-label for="published_at" :value="'Publish At (optional)'" />
            <x-text-input
                id="published_at"
                name="published_at"
                type="datetime-local"
                class="mt-1 block w-full"
                :value="old('published_at', optional($post->published_at)->format('Y-m-d\TH:i'))"
            />
        </div>
    </div>

    <div>
        <x-input-label for="categories" :value="'Categories (comma separated)'" />
        <x-text-input
            id="categories"
            name="categories"
            type="text"
            class="mt-1 block w-full"
            :value="$selectedCategories"
            placeholder="Tech, Laravel, Security"
        />
        @if (! empty($existingCategories))
            <p class="mt-1 text-xs text-gray-500">Existing: {{ implode(', ', $existingCategories) }}</p>
        @endif
    </div>

    <div>
        <x-input-label for="tags" :value="'Tags (comma separated)'" />
        <x-text-input
            id="tags"
            name="tags"
            type="text"
            class="mt-1 block w-full"
            :value="$selectedTags"
            placeholder="OAuth, SEO, 2FA"
        />
        @if (! empty($existingTags))
            <p class="mt-1 text-xs text-gray-500">Existing: {{ implode(', ', $existingTags) }}</p>
        @endif
    </div>

    <div class="grid gap-5 md:grid-cols-2">
        <div>
            <x-input-label for="meta_title" :value="'Meta Title'" />
            <x-text-input id="meta_title" name="meta_title" type="text" class="mt-1 block w-full" :value="old('meta_title', $post->meta_title)" />
        </div>

        <div>
            <x-input-label for="focus_keyword" :value="'Focus Keyword'" />
            <x-text-input id="focus_keyword" name="focus_keyword" type="text" class="mt-1 block w-full" :value="old('focus_keyword', $post->focus_keyword)" />
        </div>
    </div>

    <div>
        <x-input-label for="meta_description" :value="'Meta Description'" />
        <textarea id="meta_description" name="meta_description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('meta_description', $post->meta_description) }}</textarea>
    </div>

    <div class="flex gap-3">
        <x-primary-button>{{ $submitLabel }}</x-primary-button>
        <a href="{{ route('posts.index') }}" class="inline-flex items-center rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
            Cancel
        </a>
    </div>
</form>
