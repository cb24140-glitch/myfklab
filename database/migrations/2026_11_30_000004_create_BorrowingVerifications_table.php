<?php

/*
 * MyFKLab approved schema — FROZEN. Do not edit without project-leader approval.
 * Source of truth: approved ERD + Data Dictionary (see docs/DATABASE_SCHEMA.md).
 *
 * Table: BorrowingVerifications   Owner: Module 1
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('BorrowingVerifications', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->integer('verification_id', true);               // INT, PK
            $table->integer('user_id');                             // INT, FK User.user_id, Not Null
            $table->string('student_id_document', 255);             // VARCHAR(255), Not Null
            $table->string('course_enrollment_document', 255);      // VARCHAR(255), Not Null
            $table->enum('verification_status', ['Pending', 'Approved', 'Rejected']); // ENUM, Not Null
            $table->integer('reviewed_by')->nullable();             // INT, FK User.user_id
            $table->text('review_remarks')->nullable();             // TEXT
            $table->dateTime('submitted_at');                       // DATETIME, Not Null
            $table->dateTime('reviewed_at')->nullable();            // DATETIME

            $table->foreign('user_id')->references('user_id')->on('User');
            $table->foreign('reviewed_by')->references('user_id')->on('User');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('BorrowingVerifications');
    }
};
