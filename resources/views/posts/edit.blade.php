<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Edit Post
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @include('posts.partials.form', [
                        'action' => route('posts.update', $post),
                        'method' => 'PUT',
                        'post' => $post,
                        'existingCategories' => $existingCategories,
                        'existingTags' => $existingTags,
                        'submitLabel' => 'Save Changes',
                    ])
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
