<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $courses = Course::all();
        $enrolledCourseIds = $request->user()
            ->enrolments()
            ->pluck('course_id')
            ->toArray();

        return view('courses.index', compact('courses', 'enrolledCourseIds'));
    }
}