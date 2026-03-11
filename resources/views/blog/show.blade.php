<x-layouts.public>
    @php
        $postUrl = route('blog.show', $post->slug);
        $description = $post->meta_description ?: \Illuminate\Support\Str::limit(strip_tags($post->excerpt ?: $post->content), 155);

        $blogPostingSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $post->title,
            'description' => $description,
            'datePublished' => optional($post->published_at)->toAtomString(),
            'dateModified' => optional($post->updated_at)->toAtomString(),
            'author' => [
                '@type' => 'Person',
                'name' => $post->user->name,
            ],
            'mainEntityOfPage' => $postUrl,
            'url' => $postUrl,
        ];

        $breadcrumbSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Blog',
                    'item' => route('blog.index'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $post->title,
                    'item' => $postUrl,
                ],
            ],
        ];
    @endphp

    @push('head')
        <script type="application/ld+json">{!! json_encode($blogPostingSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endpush

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <a href="{{ route('blog.index') }}" class="text-sm text-indigo-600 hover:text-indigo-500">← Back to blog</a>

        <article class="mt-4 bg-white border border-gray-200 rounded-lg p-6 sm:p-8">
            <h1 class="text-3xl font-bold text-gray-900">{{ $post->title }}</h1>
            <p class="mt-2 text-sm text-gray-500">
                {{ $post->published_at?->format('d M Y H:i') }} • {{ $post->user->name }}
            </p>

            @if ($post->categories->isNotEmpty() || $post->tags->isNotEmpty())
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($post->categories as $category)
                        <a href="{{ route('categories.show', $category->slug) }}" class="rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-700 hover:bg-gray-200">
                            #{{ $category->name }}
                        </a>
                    @endforeach
                    @foreach ($post->tags as $tag)
                        <a href="{{ route('tags.show', $tag->slug) }}" class="rounded-full bg-indigo-50 px-3 py-1 text-xs text-indigo-700 hover:bg-indigo-100">
                            {{ $tag->name }}
                        </a>
                    @endforeach
                </div>
            @endif

            <div class="prose prose-gray max-w-none mt-6">
                {!! nl2br(e($post->content)) !!}
            </div>
        </article>

        <section class="mt-6 bg-white border border-gray-200 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-gray-900">Share this post</h2>
            <div class="mt-3 flex flex-wrap gap-2">
                <a
                    href="https://twitter.com/intent/tweet?url={{ urlencode($postUrl) }}&text={{ urlencode($post->title) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50"
                >
                    X / Twitter
                </a>
                <a
                    href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($postUrl) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50"
                >
                    Facebook
                </a>
                <a
                    href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($postUrl) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50"
                >
                    LinkedIn
                </a>
                <a
                    href="https://wa.me/?text={{ urlencode($post->title . ' ' . $postUrl) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50"
                >
                    WhatsApp
                </a>
                <button
                    type="button"
                    data-copy-url="{{ $postUrl }}"
                    class="rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50"
                >
                    Copy Link
                </button>
            </div>
        </section>

        <section class="mt-6 bg-white border border-gray-200 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-gray-900">Comments</h2>

            @auth
                <form method="POST" action="{{ route('comments.store', $post) }}" class="mt-4 space-y-3">
                    @csrf
                    <textarea
                        name="content"
                        rows="4"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        placeholder="Write your comment..."
                        required
                    >{{ old('content') }}</textarea>
                    <x-primary-button>Submit Comment</x-primary-button>
                </form>
            @else
                <p class="mt-3 text-sm text-gray-600">
                    <a href="{{ route('login') }}" class="text-indigo-600 hover:text-indigo-500">Login</a>
                    untuk menulis komentar.
                </p>
            @endauth

            <div class="mt-6 space-y-4">
                @forelse ($post->comments as $comment)
                    <article class="rounded-md border border-gray-200 p-4">
                        <p class="text-sm text-gray-700">{{ $comment->content }}</p>
                        <p class="mt-2 text-xs text-gray-500">
                            {{ $comment->user->name }} • {{ $comment->created_at->format('d M Y H:i') }}
                        </p>
                    </article>
                @empty
                    <p class="text-sm text-gray-500">Belum ada komentar yang disetujui.</p>
                @endforelse
            </div>
        </section>
    </div>

    <script>
        document.querySelectorAll('[data-copy-url]').forEach((button) => {
            button.addEventListener('click', async () => {
                const link = button.getAttribute('data-copy-url');
                if (!link) return;
                await navigator.clipboard.writeText(link);
                button.textContent = 'Copied!';
                setTimeout(() => {
                    button.textContent = 'Copy Link';
                }, 1200);
            });
        });
    </script>
</x-layouts.public>
