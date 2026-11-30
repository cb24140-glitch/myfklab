<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `EquipmentReturn` — owner: Module 3.
 * Schema is FROZEN: see docs/DATABASE_SCHEMA.md.
 */
class EquipmentReturn extends Model
{
    public const CONDITIONS = ['Good', 'Minor Damage', 'Severe Damage', 'Missing'];

    protected $table = 'EquipmentReturn';
    protected $primaryKey = 'return_id';
    public $timestamps = false;

    protected $fillable = [
        'returned_at', 'equipment_condition', 'return_note', 'violation_flagged', 'request_id', 'returned_to',
    ];

    protected function casts(): array
    {
        return [
            'returned_at' => 'datetime',
            'violation_flagged' => 'boolean',
        ];
    }

    /** ERD: BorrowingRequest Has EquipmentReturn */
    public function borrowingRequest(): BelongsTo
    {
        return $this->belongsTo(BorrowingRequest::class, 'request_id', 'request_id');
    }

    /** ERD: User Processes EquipmentReturn (EquipmentReturn.returned_to) */
    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_to', 'user_id');
    }
}
