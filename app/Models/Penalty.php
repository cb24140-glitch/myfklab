<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `Penalties` — owner: Module 4.
 * Schema is FROZEN: see docs/DATABASE_SCHEMA.md.
 * issued_at is filled by the database default (CURRENT_TIMESTAMP).
 */
class Penalty extends Model
{
    public const STATUSES = ['active', 'cleared', 'waived'];

    protected $table = 'Penalties';
    protected $primaryKey = 'penalty_id';
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'rule_id', 'booking_id', 'request_id', 'points_assigned', 'fine_amount',
        'restriction_until', 'penalty_status', 'issued_by', 'issued_at', 'resolved_by', 'resolved_at',
        'qr_code', 'payment_due_date',
    ];

    protected function casts(): array
    {
        return [
            'points_assigned' => 'integer',
            'fine_amount' => 'decimal:2',
            'restriction_until' => 'datetime',
            'issued_at' => 'datetime',
            'resolved_at' => 'datetime',
            'payment_due_date' => 'date',
        ];
    }

    /** ERD: User Receives Penalties */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /** ERD: PenaltyRules Defines Penalties */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(PenaltyRule::class, 'rule_id', 'rule_id');
    }

    /** ERD: SlotBooking Relates to Penalties (optional) */
    public function slotBooking(): BelongsTo
    {
        return $this->belongsTo(SlotBooking::class, 'booking_id', 'booking_id');
    }

    /** ERD: BorrowingRequest Relates to Penalties (optional) */
    public function borrowingRequest(): BelongsTo
    {
        return $this->belongsTo(BorrowingRequest::class, 'request_id', 'request_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by', 'user_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by', 'user_id');
    }
}
