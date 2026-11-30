<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table `LabVenue` — owner: Module 2, referenced by Module 1 (Equipment).
 * Schema is FROZEN: see docs/DATABASE_SCHEMA.md.
 */
class LabVenue extends Model
{
    public const STATUSES = ['Open', 'Temporarily Closed', 'Maintenance'];

    protected $table = 'LabVenue';
    protected $primaryKey = 'venue_id';
    public $timestamps = false;

    protected $fillable = [
        'venue_name', 'venue_type', 'venue_location', 'venue_capacity', 'venue_status', 'venue_description',
    ];

    protected function casts(): array
    {
        return [
            'venue_capacity' => 'integer',
        ];
    }

    /** ERD: LabVenue Houses Equipment */
    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class, 'venue_id', 'venue_id');
    }

    /** ERD: LabVenue Contains LabSpace */
    public function spaces(): HasMany
    {
        return $this->hasMany(LabSpace::class, 'venue_id', 'venue_id');
    }
}
