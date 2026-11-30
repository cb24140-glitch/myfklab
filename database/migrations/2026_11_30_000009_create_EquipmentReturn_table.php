<?php

/*
 * MyFKLab approved schema — FROZEN. Do not edit without project-leader approval.
 * Source of truth: approved ERD + Data Dictionary (see docs/DATABASE_SCHEMA.md).
 *
 * Table: EquipmentReturn   Owner: Module 3
 * Column names and attribute set follow the ERD (approved decision); types/sizes/defaults follow
 * the Data Dictionary. returned_to is ERD-only, so its type is inferred (INT FK User, NOT NULL:
 * the ERD shows every return processed by exactly one User).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('EquipmentReturn', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->integer('return_id', true);                     // INT(11), PK
            $table->dateTime('returned_at');                        // DATETIME, Not Null (DD: Return_Timestamp)
            $table->enum('equipment_condition', ['Good', 'Minor Damage', 'Severe Damage', 'Missing']); // ENUM, Not Null
            $table->string('return_note', 255)->nullable();         // VARCHAR(255), Nullable
            $table->boolean('violation_flagged')->nullable()->default(0); // TINYINT(1), Default 0 (no NOT NULL in DD)
            $table->integer('request_id')->unique();                // INT(11), FK BorrowingRequest.request_id, Not Null, Unique
            $table->integer('returned_to');                         // INT, FK User.user_id, NOT NULL (ERD-only, inferred)

            $table->foreign('request_id')->references('request_id')->on('BorrowingRequest');
            $table->foreign('returned_to')->references('user_id')->on('User');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('EquipmentReturn');
    }
};
