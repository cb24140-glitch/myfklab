<?php

/*
 * MyFKLab approved schema — FROZEN. Do not edit without project-leader approval.
 * Source of truth: approved ERD + Data Dictionary (see docs/DATABASE_SCHEMA.md).
 *
 * Table: User   Owner: Module 1 (shared by all modules)
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('User', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->integer('user_id', true);                       // INT, PK
            $table->string('university_id', 20)->unique();          // VARCHAR(20), Unique, Not Null
            $table->string('full_name', 150);                       // VARCHAR(150), Not Null
            $table->string('email', 150)->unique();                 // VARCHAR(150), Unique, Not Null
            $table->string('password', 255);                        // VARCHAR(255), Not Null (hashed)
            $table->enum('role', ['Student', 'Lab Technical Staff', 'System Administrator']); // ENUM, Not Null
            $table->string('phone_number', 20)->nullable();         // VARCHAR(20)
            $table->string('academic_program', 100)->nullable();    // VARCHAR(100)
            $table->string('study_level', 30)->nullable();          // VARCHAR(30)
            $table->string('emergency_contact_name', 150)->nullable();  // VARCHAR(150)
            $table->string('emergency_contact_phone', 20)->nullable();  // VARCHAR(20)
            $table->enum('account_status', ['Pending', 'Approved', 'Rejected']); // ENUM, Not Null
            $table->string('profile_image', 255)->nullable();       // VARCHAR(255)
            $table->integer('verified_by')->nullable();             // INT, FK User.user_id
            $table->dateTime('verified_at')->nullable();            // DATETIME
            $table->dateTime('created_at');                         // DATETIME, Not Null
            $table->dateTime('updated_at')->nullable();             // DATETIME
            $table->dateTime('deleted_at')->nullable();             // DATETIME

            $table->foreign('verified_by')->references('user_id')->on('User');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('User');
    }
};
