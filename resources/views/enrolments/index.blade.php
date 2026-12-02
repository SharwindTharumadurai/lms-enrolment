<x-app-layout>
    <div class="max-w-3xl mx-auto p-6">
        <div class="flex justify-between items-center mb-4">
            <h1 class="text-xl font-bold">My Enrolments</h1>
            <a href="{{ route('courses.index') }}" class="underline text-blue-600">Browse Courses</a>
        </div>

        @if (session('status'))
            <div class="mb-4 text-green-600 text-sm">{{ session('status') }}</div>
        @endif

        @forelse ($enrolments as $enrolment)
            <div class="border p-4 mb-3 rounded bg-white flex justify-between items-center">
                <div>
                    <h2 class="font-semibold">{{ $enrolment->course->title }}</h2>
                    <p class="text-xs text-gray-500">Status: {{ $enrolment->status }}</p>
                </div>

                <form method="POST" action="{{ route('enrolments.destroy', $enrolment) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3 py-1 bg-red-600 text-white rounded text-sm">
                        Cancel Enrolment
                    </button>
                </form>
            </div>
        @empty
            <p class="text-gray-600">You are not enrolled in any courses yet.</p>
        @endforelse
    </div>
</x-app-layout>