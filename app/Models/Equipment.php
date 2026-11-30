<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Table `Equipment` — owner: Module 1, used by Module 3.
 * Schema is FROZEN: see docs/DATABASE_SCHEMA.md.
 * Has deleted_at (soft deletes) but no created_at / updated_at.
 */
class Equipment extends Model
{
    use SoftDeletes;

    protected $table = 'Equipment';
    protected $primaryKey = 'equipment_id';
    public $timestamps = false;

    protected $fillable = [
        'equipment_name', 'equipment_specifications', 'equipment_owner', 'venue_id',
        'equipment_availability_status', 'equipment_QrCode', 'registered_by',
    ];

    protected function casts(): array
    {
        return [
            'deleted_at' => 'datetime',
        ];
    }

    /** ERD: LabVenue Houses Equipment */
    public function venue(): BelongsTo
    {
        return $this->belongsTo(LabVenue::class, 'venue_id', 'venue_id');
    }

    /** ERD: User Registers Equipment */
    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by', 'user_id');
    }

    /** ERD: Equipment Has BorrowingRequest */
    public function borrowingRequests(): HasMany
    {
        return $this->hasMany(BorrowingRequest::class, 'equipment_id', 'equipment_id');
    }
}
