<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `BorrowingVerifications` — owner: Module 1.
 * Schema is FROZEN: see docs/DATABASE_SCHEMA.md.
 */
class BorrowingVerification extends Model
{
    public const STATUS_PENDING = 'Pending';
    public const STATUS_APPROVED = 'Approved';
    public const STATUS_REJECTED = 'Rejected';
    public const STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_REJECTED];

    protected $table = 'BorrowingVerifications';
    protected $primaryKey = 'verification_id';
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'student_id_document', 'course_enrollment_document', 'verification_status',
        'reviewed_by', 'review_remarks', 'submitted_at', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /** ERD: User Submits BorrowingVerifications */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by', 'user_id');
    }
}
