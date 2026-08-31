<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Visit extends Model
{
    use HasFactory;

    protected $fillable = [
        'visitor_id',
        'employee_id',
        'badge_number',
        'check_in_at',
        'check_out_at',
        'notes',
        'is_blacklisted',
    ];

    public function visitor()
    {
        return $this->belongsTo(Visitor::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
    

    protected static function booted(): void
    {
        static::creating(function ($visit) {
            if (empty($visit->badge_number)) {
                $latestId = static::max('id') ?? 0;
                $visit->badge_number = 'CARD-' . str_pad($latestId + 1, 3, '0', STR_PAD_LEFT);
            }
        });
    }
}