<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Manage Posts
            </h2>
            <a href="{{ route('posts.create') }}" class="inline-flex items-center rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">
                New Post
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b">
                                <th class="py-2 text-left">Title</th>
                                <th class="py-2 text-left">Status</th>
                                <th class="py-2 text-left">Published At</th>
                                <th class="py-2 text-left">Author</th>
                                <th class="py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($posts as $post)
                                <tr class="border-b">
                                    <td class="py-3">
                                        <a href="{{ route('posts.show', $post) }}" class="font-medium text-gray-900 hover:text-indigo-600">
                                            {{ $post->title }}
                                        </a>
                                    </td>
                                    <td class="py-3">
                                        <span class="rounded-full px-3 py-1 text-xs {{ $post->status === 'published' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' }}">
                                            {{ strtoupper($post->status) }}
                                        </span>
                                    </td>
                                    <td class="py-3">{{ $post->published_at?->format('d M Y H:i') ?? '-' }}</td>
                                    <td class="py-3">{{ $post->user->name }}</td>
                                    <td class="py-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('posts.edit', $post) }}" class="text-indigo-600 hover:text-indigo-500">Edit</a>
                                            <form method="POST" action="{{ route('posts.destroy', $post) }}" onsubmit="return confirm('Delete this post?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-500">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-gray-500">No posts found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    <div class="mt-6">
                        {{ $posts->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
