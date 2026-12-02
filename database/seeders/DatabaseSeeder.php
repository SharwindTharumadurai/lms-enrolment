<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Student A',
            'email' => 'studenta@test.com',
            'password' => Hash::make('password'),
            'role' => 'student',
        ]);

        User::create([
            'name' => 'Student B',
            'email' => 'studentb@test.com',
            'password' => Hash::make('password'),
            'role' => 'student',
        ]);

        Course::create([
            'title' => 'Intro to Web Security (OWASP Top 10)',
            'description' => 'Learn Broken Access Control, IDOR, SQLi, and XSS.',
        ]);

        Course::create([
            'title' => 'Laravel & MySQL QA Fundamentals',
            'description' => 'Testing routes, controllers, middleware, and database integrity.',
        ]);
    }
}