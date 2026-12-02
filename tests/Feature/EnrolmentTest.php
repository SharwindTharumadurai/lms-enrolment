<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrolment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrolmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_courses_or_enrolments(): void
    {
        $this->get('/courses')->assertRedirect('/login');
        $this->get('/enrolments')->assertRedirect('/login');
    }

    public function test_authenticated_student_can_enrol_in_a_course(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::create([
            'title' => 'Intro to Web Security (OWASP Top 10)',
            'description' => 'Learn Broken Access Control, IDOR, SQLi, and XSS.',
        ]);

        $this->actingAs($student)
            ->post(route('enrolments.store', $course))
            ->assertRedirect(route('enrolments.index'));

        $this->assertDatabaseHas('enrolments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'enrolled',
        ]);
    }

    public function test_duplicate_enrolment_in_the_same_course_is_prevented(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::create([
            'title' => 'Laravel & MySQL QA Fundamentals',
            'description' => 'Testing routes, controllers, middleware, and database integrity.',
        ]);

        $this->actingAs($student)->post(route('enrolments.store', $course));
        $this->actingAs($student)->post(route('enrolments.store', $course));

        $this->assertEquals(
            1,
            Enrolment::where('user_id', $student->id)
                ->where('course_id', $course->id)
                ->count()
        );
    }

    public function test_student_can_cancel_their_own_enrolment(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::create([
            'title' => 'Intro to Web Security (OWASP Top 10)',
            'description' => 'Learn Broken Access Control, IDOR, SQLi, and XSS.',
        ]);

        $enrolment = Enrolment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'enrolled',
        ]);

        $this->actingAs($student)
            ->delete(route('enrolments.destroy', $enrolment))
            ->assertRedirect(route('enrolments.index'));

        $this->assertDatabaseMissing('enrolments', [
            'id' => $enrolment->id,
        ]);
    }

    public function test_student_b_cannot_delete_student_a_enrolment_idor_protection(): void
    {
        $studentA = User::factory()->create([
            'email' => 'studenta@test.com',
            'role' => 'student',
        ]);
        $studentB = User::factory()->create([
            'email' => 'studentb@test.com',
            'role' => 'student',
        ]);
        $course = Course::create([
            'title' => 'Intro to Web Security (OWASP Top 10)',
            'description' => 'Learn Broken Access Control, IDOR, SQLi, and XSS.',
        ]);

        $studentAEnrolment = Enrolment::create([
            'user_id' => $studentA->id,
            'course_id' => $course->id,
            'status' => 'enrolled',
        ]);

        $this->actingAs($studentB)
            ->delete(route('enrolments.destroy', $studentAEnrolment))
            ->assertForbidden();

        $this->assertDatabaseHas('enrolments', [
            'id' => $studentAEnrolment->id,
            'user_id' => $studentA->id,
        ]);
    }
}