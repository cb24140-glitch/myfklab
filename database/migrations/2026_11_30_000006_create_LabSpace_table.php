<?php

/*
 * MyFKLab approved schema — FROZEN. Do not edit without project-leader approval.
 * Source of truth: approved ERD + Data Dictionary (see docs/DATABASE_SCHEMA.md).
 *
 * Table: LabSpace   Owner: Module 2
 * Column names follow the ERD (approved decision); types/sizes/defaults follow the Data Dictionary.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('LabSpace', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->integer('space_id', true);                      // INT(11), PK
            $table->string('space_number', 20);                     // VARCHAR(20), Not Null
            $table->string('space_type', 50);                       // VARCHAR(50), Not Null
            $table->enum('space_status', ['Available', 'Occupied', 'Closed'])
                ->default('Available');                             // ENUM, Not Null, Default 'Available'
            $table->integer('venue_id');                            // INT(11), FK LabVenue.venue_id, Not Null

            $table->foreign('venue_id')->references('venue_id')->on('LabVenue');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('LabSpace');
    }
};
