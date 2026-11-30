<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table `SlotBooking` — owner: Module 2.
 * Schema is FROZEN: see docs/DATABASE_SCHEMA.md.
 */
class SlotBooking extends Model
{
    public const STATUSES = ['Pending', 'Confirmed', 'Checked-In', 'Completed', 'Cancelled'];

    protected $table = 'SlotBooking';
    protected $primaryKey = 'booking_id';
    public $timestamps = false;

    protected $fillable = [
        'booking_date', 'start_time', 'end_time', 'booking_status', 'qr_code',
        'checkedin_at', 'checkedout_at', 'purpose', 'user_id', 'space_id',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'checkedin_at' => 'datetime',
            'checkedout_at' => 'datetime',
        ];
    }

    /** ERD: User Makes SlotBooking */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /** ERD: LabSpace Has SlotBooking */
    public function space(): BelongsTo
    {
        return $this->belongsTo(LabSpace::class, 'space_id', 'space_id');
    }

    /** ERD: SlotBooking Relates to Penalties */
    public function penalties(): HasMany
    {
        return $this->hasMany(Penalty::class, 'booking_id', 'booking_id');
    }
}
