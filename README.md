<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

# LMS Course Enrolment Mini-App (`lms-enrolment`)

A local Laravel + MySQL course-enrolment web application built to demonstrate authentication, role-based access control (RBAC), database integrity constraints, and server-side protection against Insecure Direct Object References (IDOR).

## Tech Stack

- **Backend:** PHP 8.3, Laravel
- **Database:** MySQL 8.4 (`lms_mini`)
- **Frontend:** Blade, Tailwind CSS, Alpine.js (Laravel Breeze)
- **Testing:** PHPUnit / Laravel Feature Tests

## Key Features & Security Controls

- **Authentication & Route Protection:** All course browsing and enrolment endpoints require an authenticated session (`auth` middleware).
- **Ownership Enforcement (IDOR Prevention):** `EnrolmentController@destroy` explicitly verifies resource ownership on the server (`abort_unless($enrolment->user_id === $request->user()->id, 403);`) so users cannot view or cancel another student's enrolments by manipulating record IDs.
- **Database Integrity:** Foreign keys with `cascadeOnDelete()` and a composite unique constraint on `enrolments(user_id, course_id)` prevent orphaned records and duplicate enrolments at both the application and database layers.
- **CSRF Protection:** State-changing `POST` and `DELETE` requests validate CSRF tokens.

## Local Setup

1. **Clone the repository**
   ```bash
   git clone [https://github.com/SharwindTharumadurai/lms-enrolment.git](https://github.com/SharwindTharumadurai/lms-enrolment.git)
   cd lms-enrolment
