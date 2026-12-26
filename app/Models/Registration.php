<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Registration extends Model
{
    public $timestamps = false; // the table only has registered_at

    protected $fillable = ['user_id', 'event_id'];

    protected $casts = ['registered_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(function (Registration $registration) {
            $registration->registered_at ??= now();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}