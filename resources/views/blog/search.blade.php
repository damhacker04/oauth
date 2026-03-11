<x-layouts.public>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-bold text-gray-900">Search Articles</h1>

        <form method="GET" action="{{ route('search') }}" class="mt-4 max-w-xl">
            <div class="flex gap-2">
                <input
                    type="text"
                    name="q"
                    value="{{ $keyword }}"
                    placeholder="Keyword..."
                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                <button type="submit" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">
                    Search
                </button>
            </div>
        </form>

        @if ($keyword !== '')
            <p class="mt-3 text-sm text-gray-600">Hasil pencarian untuk: <strong>{{ $keyword }}</strong></p>
        @endif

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
                </article>
            @empty
                <div class="md:col-span-2 lg:col-span-3 rounded-lg border border-dashed border-gray-300 p-8 text-center text-gray-600">
                    Artikel tidak ditemukan.
                </div>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $posts->links() }}
        </div>
    </div>
</x-layouts.public>
