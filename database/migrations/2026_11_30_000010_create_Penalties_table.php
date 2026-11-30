<?php

/*
 * MyFKLab approved schema — FROZEN. Do not edit without project-leader approval.
 * Source of truth: approved ERD + Data Dictionary (see docs/DATABASE_SCHEMA.md).
 *
 * Table: Penalties   Owner: Module 4
 * qr_code and payment_due_date are ERD-only (approved decision), so their types are inferred:
 * qr_code VARCHAR(255) NULL (matches the other qr_code columns), payment_due_date DATE NULL.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('Penalties', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->integer('penalty_id', true);                    // INT(11), PK, AUTO_INCREMENT, NOT NULL
            $table->integer('user_id');                             // INT(11), FK User.user_id, NOT NULL
            $table->integer('rule_id');                             // INT(11), FK PenaltyRules.rule_id, NOT NULL
            $table->integer('booking_id')->nullable();              // INT(11), FK SlotBooking.booking_id, NULL
            $table->integer('request_id')->nullable();              // INT(11), FK BorrowingRequest.request_id, NULL
            $table->integer('points_assigned')->default(0);         // INT(11), NOT NULL, DEFAULT 0
            $table->decimal('fine_amount', 10, 2)->default(0.00);   // DECIMAL(10,2), NOT NULL, DEFAULT 0.00
            $table->dateTime('restriction_until')->nullable();      // DATETIME, NULL
            $table->enum('penalty_status', ['active', 'cleared', 'waived'])
                ->default('active');                                // ENUM, NOT NULL, DEFAULT 'active'
            $table->integer('issued_by')->nullable();               // INT(11), FK User.user_id, NULL
            $table->timestamp('issued_at')->useCurrent();           // TIMESTAMP, NOT NULL, DEFAULT CURRENT_TIMESTAMP
            $table->integer('resolved_by')->nullable();             // INT(11), FK User.user_id, NULL
            $table->dateTime('resolved_at')->nullable();            // DATETIME, NULL
            $table->string('qr_code', 255)->nullable();             // ERD-only, inferred VARCHAR(255) NULL
            $table->date('payment_due_date')->nullable();           // ERD-only, inferred DATE NULL

            $table->foreign('user_id')->references('user_id')->on('User');
            $table->foreign('rule_id')->references('rule_id')->on('PenaltyRules');
            $table->foreign('booking_id')->references('booking_id')->on('SlotBooking');
            $table->foreign('request_id')->references('request_id')->on('BorrowingRequest');
            $table->foreign('issued_by')->references('user_id')->on('User');
            $table->foreign('resolved_by')->references('user_id')->on('User');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('Penalties');
    }
};
