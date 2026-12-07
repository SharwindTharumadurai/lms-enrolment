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

    public function test_guest_cannot_enrol_or_cancel_an_enrolment(): void
    {
        $owner = User::factory()->create(['role' => 'student']);
        $course = Course::create(['title' => 'Course', 'description' => 'Desc']);
        $enrolment = Enrolment::create(['user_id' => $owner->id, 'course_id' => $course->id, 'status' => 'enrolled']);

        $this->post(route('enrolments.store', $course))->assertRedirect('/login');
        $this->delete(route('enrolments.destroy', $enrolment))->assertRedirect('/login');

        $this->assertDatabaseCount('enrolments', 1);
        $this->assertModelExists($enrolment);
    }

    public function test_enrolment_list_only_shows_the_current_students_enrolments(): void
    {
        $studentA = User::factory()->create(['role' => 'student']);
        $studentB = User::factory()->create(['role' => 'student']);
        $courseA = Course::create(['title' => 'Course Only A Takes', 'description' => 'Desc']);
        $courseB = Course::create(['title' => 'Course Only B Takes', 'description' => 'Desc']);
        Enrolment::create(['user_id' => $studentA->id, 'course_id' => $courseA->id, 'status' => 'enrolled']);
        Enrolment::create(['user_id' => $studentB->id, 'course_id' => $courseB->id, 'status' => 'enrolled']);

        $this->actingAs($studentB)
            ->get(route('enrolments.index'))
            ->assertOk()
            ->assertSee('Course Only B Takes')
            ->assertDontSee('Course Only A Takes');
    }

    public function test_enrolment_ignores_a_user_id_supplied_in_the_request(): void
    {
        $studentA = User::factory()->create(['role' => 'student']);
        $studentB = User::factory()->create(['role' => 'student']);
        $course = Course::create(['title' => 'Course', 'description' => 'Desc']);

        $this->actingAs($studentB)
            ->post(route('enrolments.store', $course), ['user_id' => $studentA->id, 'status' => 'completed']);

        $this->assertDatabaseMissing('enrolments', ['user_id' => $studentA->id]);
        $this->assertDatabaseHas('enrolments', ['user_id' => $studentB->id, 'course_id' => $course->id, 'status' => 'enrolled']);
    }

    public function test_student_with_unverified_email_cannot_enrol(): void
    {
        $student = User::factory()->unverified()->create(['role' => 'student']);
        $course = Course::create(['title' => 'Course', 'description' => 'Desc']);

        $this->actingAs($student)
            ->post(route('enrolments.store', $course))
            ->assertRedirect(route('verification.notice'));

        $this->assertDatabaseMissing('enrolments', ['user_id' => $student->id]);
    }

    public function test_enrolment_endpoint_is_rate_limited(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        for ($attempt = 1; $attempt <= 60; $attempt++) {
            $course = Course::create(['title' => "Course {$attempt}", 'description' => 'Desc']);
            $this->actingAs($student)->post(route('enrolments.store', $course));
        }

        $extraCourse = Course::create(['title' => 'Course 61', 'description' => 'Desc']);

        $this->actingAs($student)
            ->post(route('enrolments.store', $extraCourse))
            ->assertTooManyRequests();
    }
}
