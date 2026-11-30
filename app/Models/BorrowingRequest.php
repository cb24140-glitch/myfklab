<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Table `BorrowingRequest` — owner: Module 3.
 * Schema is FROZEN: see docs/DATABASE_SCHEMA.md.
 */
class BorrowingRequest extends Model
{
    public const STATUSES = ['Pending', 'Approved', 'Rejected', 'Borrowed', 'Returned', 'Overdue'];

    protected $table = 'BorrowingRequest';
    protected $primaryKey = 'request_id';
    public $timestamps = false;

    protected $fillable = [
        'request_date', 'pickup_at', 'expected_return_at', 'request_status', 'qr_code',
        'user_id', 'issued_by', 'equipment_id',
    ];

    protected function casts(): array
    {
        return [
            'request_date' => 'date',
            'pickup_at' => 'datetime',
            'expected_return_at' => 'date',
        ];
    }

    /** ERD: User Requests BorrowingRequest (the borrower) */
    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /** BorrowingRequest.issued_by (staff who issued the item) */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by', 'user_id');
    }

    /** ERD: Equipment Has BorrowingRequest */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id', 'equipment_id');
    }

    /** ERD: BorrowingRequest Has EquipmentReturn (zero or one; request_id is unique) */
    public function equipmentReturn(): HasOne
    {
        return $this->hasOne(EquipmentReturn::class, 'request_id', 'request_id');
    }

    /** ERD: BorrowingRequest Relates to Penalties */
    public function penalties(): HasMany
    {
        return $this->hasMany(Penalty::class, 'request_id', 'request_id');
    }
}
