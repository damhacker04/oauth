<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Comment Moderation
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow sm:rounded-lg p-6">
                <form method="GET" action="{{ route('admin.comments.index') }}" class="mb-6">
                    <label for="status" class="text-sm font-medium text-gray-700">Filter status</label>
                    <div class="mt-2 flex gap-2">
                        <select id="status" name="status" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="pending" @selected($statusFilter === 'pending')>Pending</option>
                            <option value="approved" @selected($statusFilter === 'approved')>Approved</option>
                            <option value="rejected" @selected($statusFilter === 'rejected')>Rejected</option>
                        </select>
                        <button type="submit" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">
                            Apply
                        </button>
                    </div>
                </form>

                <div class="space-y-4">
                    @forelse ($comments as $comment)
                        <article class="rounded-lg border border-gray-200 p-4">
                            <p class="text-sm text-gray-700">{{ $comment->content }}</p>
                            <p class="mt-2 text-xs text-gray-500">
                                {{ $comment->user->name }} •
                                Post: {{ $comment->post->title }} •
                                {{ $comment->created_at->format('d M Y H:i') }}
                            </p>
                            <div class="mt-3 flex gap-3">
                                <form method="POST" action="{{ route('admin.comments.approve', $comment) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-sm text-green-700 hover:text-green-600">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.comments.reject', $comment) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-sm text-amber-700 hover:text-amber-600">Reject</button>
                                </form>
                                <form method="POST" action="{{ route('admin.comments.destroy', $comment) }}" onsubmit="return confirm('Delete this comment?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm text-red-700 hover:text-red-600">Delete</button>
                                </form>
                            </div>
                        </article>
                    @empty
                        <p class="text-sm text-gray-500">No comments in this status.</p>
                    @endforelse
                </div>

                <div class="mt-6">
                    {{ $comments->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
