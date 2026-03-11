<x-layouts.public>
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-white border border-gray-200 rounded-lg p-8 text-center">
            <h1 class="text-2xl font-bold text-gray-900">Subscription Confirmed</h1>
            <p class="mt-3 text-gray-600">
                {{ $subscriber->email }} berhasil diaktivasi untuk menerima update artikel baru.
            </p>
            <a href="{{ route('blog.index') }}" class="mt-6 inline-flex items-center rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">
                Back to Blog
            </a>
        </div>
    </div>
</x-layouts.public>
