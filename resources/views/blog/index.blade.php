<x-layouts.public>
    @php
        $breadcrumbSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Home',
                    'item' => route('home'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => 'Blog',
                    'item' => route('blog.index'),
                ],
            ],
        ];
    @endphp

    @push('head')
        <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endpush

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">{{ $heading }}</h1>
                <p class="mt-2 text-gray-600">{{ $description }}</p>
            </div>

            <form method="GET" action="{{ route('search') }}" class="w-full md:max-w-md">
                <div class="flex gap-2">
                    <input
                        type="text"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Cari artikel..."
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                    <button type="submit" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">
                        Search
                    </button>
                </div>
            </form>
        </div>

        <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($posts as $post)
                <article class="bg-white border border-gray-200 rounded-lg p-5 shadow-sm">
                    <a href="{{ route('blog.show', $post->slug) }}" class="text-xl font-semibold text-gray-900 hover:text-indigo-600">
                        {{ $post->title }}
                    </a>
                    <p class="mt-2 text-sm text-gray-500">
                        {{ $post->published_at?->format('d M Y') }} • {{ $post->user->name }}
                    </p>
                    <p class="mt-3 text-sm text-gray-700">{{ $post->excerpt }}</p>

                    @if ($post->categories->isNotEmpty())
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach ($post->categories as $category)
                                <a href="{{ route('categories.show', $category->slug) }}" class="rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-700 hover:bg-gray-200">
                                    {{ $category->name }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </article>
            @empty
                <div class="md:col-span-2 lg:col-span-3 rounded-lg border border-dashed border-gray-300 p-8 text-center text-gray-600">
                    Belum ada artikel yang dipublikasikan.
                </div>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $posts->links() }}
        </div>

        <div class="mt-10 bg-white border border-gray-200 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-gray-900">Langganan Update Artikel</h2>
            <p class="mt-1 text-sm text-gray-600">
                Dapatkan notifikasi email saat ada post baru.
            </p>
            <form method="POST" action="{{ route('subscriptions.store') }}" class="mt-4 flex flex-col gap-3 sm:flex-row">
                @csrf
                <input
                    type="email"
                    name="email"
                    required
                    placeholder="email@domain.com"
                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                    Subscribe
                </button>
            </form>
        </div>
    </div>
</x-layouts.public>
