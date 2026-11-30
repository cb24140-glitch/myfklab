<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table `PenaltyRules` — owner: Module 4.
 * Schema is FROZEN: see docs/DATABASE_SCHEMA.md.
 */
class PenaltyRule extends Model
{
    protected $table = 'PenaltyRules';
    protected $primaryKey = 'rule_id';
    public $timestamps = false;

    protected $fillable = [
        'violation_type', 'description', 'default_penalty_points', 'default_fine_amount', 'suspension_days',
    ];

    protected function casts(): array
    {
        return [
            'default_penalty_points' => 'integer',
            'default_fine_amount' => 'decimal:2',
            'suspension_days' => 'integer',
        ];
    }

    /** ERD: PenaltyRules Defines Penalties */
    public function penalties(): HasMany
    {
        return $this->hasMany(Penalty::class, 'rule_id', 'rule_id');
    }
}
