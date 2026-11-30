<?php

/*
 * MyFKLab approved schema — FROZEN. Do not edit without project-leader approval.
 * Source of truth: approved ERD + Data Dictionary (see docs/DATABASE_SCHEMA.md).
 *
 * Table: Equipment   Owner: Module 1 (used by Module 3)
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('Equipment', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->integer('equipment_id', true);                  // INT, PK
            $table->string('equipment_name', 100);                  // VARCHAR(100), Not Null
            $table->text('equipment_specifications');               // TEXT, Not Null
            $table->string('equipment_owner', 100);                 // VARCHAR(100), Not Null
            $table->integer('venue_id');                            // INT, FK LabVenue.venue_id, Not Null
            $table->dateTime('deleted_at')->nullable();             // DATETIME
            $table->string('equipment_availability_status', 30);    // VARCHAR(30), Not Null
            $table->string('equipment_QrCode', 255)->unique();      // VARCHAR(255), Unique, Not Null
            $table->integer('registered_by');                       // INT, FK User.user_id, Not Null

            $table->foreign('venue_id')->references('venue_id')->on('LabVenue');
            $table->foreign('registered_by')->references('user_id')->on('User');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('Equipment');
    }
};
