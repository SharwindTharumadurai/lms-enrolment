<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrolment;
use Illuminate\Http\Request;

class EnrolmentController extends Controller
{
    public function index(Request $request)
    {
        $enrolments = $request->user()
            ->enrolments()
            ->with('course')
            ->get();

        return view('enrolments.index', compact('enrolments'));
    }

    public function store(Request $request, Course $course)
    {
        Enrolment::firstOrCreate([
            'user_id' => $request->user()->id,
            'course_id' => $course->id,
        ], [
            'status' => 'enrolled',
        ]);

        return redirect()->route('enrolments.index')->with('status', 'Enrolled successfully.');
    }

    public function destroy(Request $request, Enrolment $enrolment)
    {
        // Server-side ownership check: prevents Student A from cancelling Student B's enrolment (IDOR)
        abort_unless($enrolment->user_id === $request->user()->id, 403);

        $enrolment->delete();

        return redirect()->route('enrolments.index')->with('status', 'Enrolment cancelled.');
    }
}