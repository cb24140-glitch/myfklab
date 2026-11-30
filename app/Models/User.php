<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Table `User` — owner: Module 1, shared by all modules.
 * Schema is FROZEN: see docs/DATABASE_SCHEMA.md.
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    // ENUM values exactly as approved
    public const ROLE_STUDENT = 'Student';
    public const ROLE_LAB_TECHNICAL_STAFF = 'Lab Technical Staff';
    public const ROLE_SYSTEM_ADMINISTRATOR = 'System Administrator';
    public const ROLES = [self::ROLE_STUDENT, self::ROLE_LAB_TECHNICAL_STAFF, self::ROLE_SYSTEM_ADMINISTRATOR];

    public const STATUS_PENDING = 'Pending';
    public const STATUS_APPROVED = 'Approved';
    public const STATUS_REJECTED = 'Rejected';
    public const ACCOUNT_STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_REJECTED];

    protected $table = 'User';
    protected $primaryKey = 'user_id';

    /**
     * The approved schema has no remember_token column, so "remember me" is disabled.
     * An empty name makes Laravel's auth guard skip remember-token reads and writes.
     */
    protected $rememberTokenName = '';

    protected $fillable = [
        'university_id', 'full_name', 'email', 'password', 'role', 'phone_number',
        'academic_program', 'study_level', 'emergency_contact_name', 'emergency_contact_phone',
        'account_status', 'profile_image', 'verified_by', 'verified_at',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'verified_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    // --- Self-reference: account verification (User.verified_by) -----------------

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by', 'user_id');
    }

    public function verifiedUsers(): HasMany
    {
        return $this->hasMany(User::class, 'verified_by', 'user_id');
    }

    // --- Module 1 -------------------------------------------------------------------

    /** ERD: User Submits BorrowingVerifications */
    public function borrowingVerifications(): HasMany
    {
        return $this->hasMany(BorrowingVerification::class, 'user_id', 'user_id');
    }

    /** BorrowingVerifications.reviewed_by */
    public function reviewedVerifications(): HasMany
    {
        return $this->hasMany(BorrowingVerification::class, 'reviewed_by', 'user_id');
    }

    /** ERD: User Registers Equipment */
    public function registeredEquipment(): HasMany
    {
        return $this->hasMany(Equipment::class, 'registered_by', 'user_id');
    }

    // --- Module 2 -------------------------------------------------------------------

    /** ERD: User Makes SlotBooking */
    public function slotBookings(): HasMany
    {
        return $this->hasMany(SlotBooking::class, 'user_id', 'user_id');
    }

    // --- Module 3 -------------------------------------------------------------------

    /** ERD: User Requests BorrowingRequest */
    public function borrowingRequests(): HasMany
    {
        return $this->hasMany(BorrowingRequest::class, 'user_id', 'user_id');
    }

    /** BorrowingRequest.issued_by */
    public function issuedBorrowingRequests(): HasMany
    {
        return $this->hasMany(BorrowingRequest::class, 'issued_by', 'user_id');
    }

    /** ERD: User Processes EquipmentReturn (EquipmentReturn.returned_to) */
    public function processedReturns(): HasMany
    {
        return $this->hasMany(EquipmentReturn::class, 'returned_to', 'user_id');
    }

    // --- Module 4 -------------------------------------------------------------------

    /** ERD: User Receives Penalties */
    public function penalties(): HasMany
    {
        return $this->hasMany(Penalty::class, 'user_id', 'user_id');
    }

    /** Penalties.issued_by */
    public function issuedPenalties(): HasMany
    {
        return $this->hasMany(Penalty::class, 'issued_by', 'user_id');
    }

    /** Penalties.resolved_by */
    public function resolvedPenalties(): HasMany
    {
        return $this->hasMany(Penalty::class, 'resolved_by', 'user_id');
    }
}
