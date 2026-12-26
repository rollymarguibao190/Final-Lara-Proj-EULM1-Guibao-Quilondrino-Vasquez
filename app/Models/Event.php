<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Event extends Model
{
    // status, featured, organization_id and review fields are left out on purpose
    protected $fillable = [
        'title', 'description', 'category', 'start_at',
        'end_at', 'venue', 'capacity', 'image_url',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'featured' => 'boolean',
    ];

        public function scopeVisibleTo($query, User $user): void
    {
        if ($user->role === 'admin') {
            return;
        }

        $query->where(function ($q) use ($user) {
            $q->where('status', 'approved');

            if ($user->role === 'staff') {
                $q->orWhereHas('organization', fn ($o) => $o->where('organizer_id', $user->id));
            }
        });
    }
        public function reviewVersion(): string
    {
        return md5(json_encode($this->only([
            'title', 'description', 'category', 'venue', 'start_at', 'end_at', 'capacity', 'image_url',
        ])));
    }
        public function registrations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Registration::class);
    }
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
        
}
