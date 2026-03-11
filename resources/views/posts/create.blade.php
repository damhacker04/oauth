<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Create Post
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @include('posts.partials.form', [
                        'action' => route('posts.store'),
                        'method' => 'POST',
                        'post' => $post,
                        'existingCategories' => $existingCategories,
                        'existingTags' => $existingTags,
                        'submitLabel' => 'Create Post',
                    ])
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
