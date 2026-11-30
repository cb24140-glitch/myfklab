<?php

/*
 * MyFKLab approved schema — FROZEN. Do not edit without project-leader approval.
 * Source of truth: approved ERD + Data Dictionary (see docs/DATABASE_SCHEMA.md).
 *
 * Table: PenaltyRules   Owner: Module 4
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('PenaltyRules', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->integer('rule_id', true);                       // INT(11), PK, AUTO_INCREMENT, NOT NULL
            $table->string('violation_type', 50)->unique();         // VARCHAR(50), UNIQUE, NOT NULL
            $table->text('description')->nullable();                // TEXT, NULL
            $table->integer('default_penalty_points')->default(0);  // INT(11), NOT NULL, DEFAULT 0
            $table->decimal('default_fine_amount', 10, 2)->default(0.00); // DECIMAL(10,2), NOT NULL, DEFAULT 0.00
            $table->integer('suspension_days')->default(0);         // INT(11), NOT NULL, DEFAULT 0
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('PenaltyRules');
    }
};
