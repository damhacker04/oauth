<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Post Preview
            </h2>
            <a href="{{ route('posts.edit', $post) }}" class="inline-flex items-center rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">
                Edit
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow sm:rounded-lg p-6">
                <h1 class="text-3xl font-bold text-gray-900">{{ $post->title }}</h1>
                <p class="mt-2 text-sm text-gray-500">
                    Status: <strong>{{ strtoupper($post->status) }}</strong>
                    @if ($post->published_at)
                        • Published at {{ $post->published_at->format('d M Y H:i') }}
                    @endif
                </p>
                <p class="mt-4 text-gray-700">{{ $post->excerpt }}</p>
                <div class="mt-6 prose prose-gray max-w-none">
                    {!! nl2br(e($post->content)) !!}
                </div>
            </div>

            <div class="bg-white shadow sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900">SEO Information</h3>
                <dl class="mt-4 space-y-2 text-sm text-gray-700">
                    <div>
                        <dt class="font-medium">Meta Title</dt>
                        <dd>{{ $post->meta_title ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium">Meta Description</dt>
                        <dd>{{ $post->meta_description ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium">Focus Keyword</dt>
                        <dd>{{ $post->focus_keyword ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium">Public URL</dt>
                        <dd>
                            <a href="{{ route('blog.show', $post->slug) }}" class="text-indigo-600 hover:text-indigo-500" target="_blank" rel="noopener noreferrer">
                                {{ route('blog.show', $post->slug) }}
                            </a>
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</x-app-layout>
