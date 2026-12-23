<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EduCore sample schema — fictional school-management demo.
 * Tables: classes, teachers, students, attendance, grades, invoices,
 * payments, books, book_issues, transport_routes, notices, exams.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('subject');
            $table->unsignedTinyInteger('experience_years')->default(0);
            $table->timestamps();
        });

        Schema::create('school_classes', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // e.g. 10-A
            $table->string('room')->nullable();
            $table->foreignId('class_teacher_id')->nullable()
                ->constrained('teachers')->nullOnDelete();
            $table->json('timetable')->nullable(); // weekly periods (sample)
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('roll_no')->unique();
            $table->string('name');
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->string('guardian_name');
            $table->string('guardian_phone');
            $table->foreignId('guardian_user_id')->nullable()
                ->constrained('users')->nullOnDelete(); // parent portal login
            $table->timestamps();
        });

        Schema::create('attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->enum('status', ['present', 'absent', 'late']);
            $table->unique(['student_id', 'date']);
            $table->timestamps();
        });

        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('subject');
            $table->decimal('marks', 5, 2); // 0–100, validated in controller
            $table->unique(['student_id', 'subject']);
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique(); // e.g. INV-2026-501
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount'); // Rs
            $table->unsignedInteger('paid')->default(0);
            $table->enum('status', ['unpaid', 'partial', 'paid'])->default('unpaid');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->enum('method', ['cash', 'bank', 'card', 'wallet']);
            $table->timestamps();
        });

        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('author');
            $table->unsignedTinyInteger('copies')->default(1);
            $table->timestamps();
        });

        Schema::create('book_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->timestamp('issued_at');
            $table->timestamp('due_at');
            $table->timestamp('returned_at')->nullable();
            $table->timestamps();
        });

        Schema::create('transport_routes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('bus');
            $table->string('driver');
            $table->unsignedTinyInteger('seats');
            $table->unsignedTinyInteger('seats_taken')->default(0);
            $table->json('stops');
            $table->timestamps();
        });

        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->enum('audience', ['everyone', 'parents', 'teachers', 'students']);
            $table->text('message');
            $table->timestamps();
        });

        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g. Mid-term
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->string('subject');
            $table->date('date');
            $table->string('room')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['exams', 'notices', 'transport_routes', 'book_issues', 'books',
                  'payments', 'invoices', 'grades', 'attendance', 'students',
                  'school_classes', 'teachers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
