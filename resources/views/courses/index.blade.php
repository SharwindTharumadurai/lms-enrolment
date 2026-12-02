<x-app-layout>
    <div class="max-w-3xl mx-auto p-6">
        <div class="flex justify-between items-center mb-4">
            <h1 class="text-xl font-bold">Available Courses</h1>
            <a href="{{ route('enrolments.index') }}" class="underline text-blue-600">My Enrolments</a>
        </div>

        @foreach ($courses as $course)
            <div class="border p-4 mb-3 rounded bg-white">
                <h2 class="font-semibold">{{ $course->title }}</h2>
                <p class="text-sm text-gray-600 mb-2">{{ $course->description }}</p>

                @if (in_array($course->id, $enrolledCourseIds))
                    <span class="text-green-600 text-sm font-medium">Already Enrolled</span>
                @else
                    <form method="POST" action="{{ route('enrolments.store', $course) }}">
                        @csrf
                        <button type="submit" class="px-3 py-1 bg-blue-600 text-white rounded text-sm">
                            Enrol
                        </button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
</x-app-layout>