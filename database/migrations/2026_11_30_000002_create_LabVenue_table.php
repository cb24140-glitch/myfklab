<?php

/*
 * MyFKLab approved schema — FROZEN. Do not edit without project-leader approval.
 * Source of truth: approved ERD + Data Dictionary (see docs/DATABASE_SCHEMA.md).
 *
 * Table: LabVenue   Owner: Module 2
 * Column names follow the ERD (approved decision); types/sizes/defaults follow the Data Dictionary.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('LabVenue', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->integer('venue_id', true);                      // INT(11), PK
            $table->string('venue_name', 100)->unique();            // VARCHAR(100), Not Null, Unique
            $table->string('venue_type', 50);                       // VARCHAR(50), Not Null
            $table->string('venue_location', 100);                  // VARCHAR(100), Not Null
            $table->integer('venue_capacity');                      // INT(11), Not Null
            $table->enum('venue_status', ['Open', 'Temporarily Closed', 'Maintenance'])
                ->default('Open');                                  // ENUM, Not Null, Default 'Open'
            $table->string('venue_description', 255)->nullable();   // VARCHAR(255), Nullable
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('LabVenue');
    }
};
