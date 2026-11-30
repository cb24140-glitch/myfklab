<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table `LabSpace` — owner: Module 2.
 * Schema is FROZEN: see docs/DATABASE_SCHEMA.md.
 */
class LabSpace extends Model
{
    public const STATUSES = ['Available', 'Occupied', 'Closed'];

    protected $table = 'LabSpace';
    protected $primaryKey = 'space_id';
    public $timestamps = false;

    protected $fillable = ['space_number', 'space_type', 'space_status', 'venue_id'];

    /** ERD: LabVenue Contains LabSpace */
    public function venue(): BelongsTo
    {
        return $this->belongsTo(LabVenue::class, 'venue_id', 'venue_id');
    }

    /** ERD: LabSpace Has SlotBooking */
    public function slotBookings(): HasMany
    {
        return $this->hasMany(SlotBooking::class, 'space_id', 'space_id');
    }
}
