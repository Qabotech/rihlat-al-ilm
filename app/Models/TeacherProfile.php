<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A teacher's subscription to the platform, managed by the super-admin. */
class TeacherProfile extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'subscription_status', 'subscription_expires_at'];

    protected function casts(): array
    {
        return ['subscription_expires_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->subscription_status === 'active'
            && ($this->subscription_expires_at === null || $this->subscription_expires_at->isFuture());
    }

    /** Status as shown to people: an "active" row past its expiry reads as expired. */
    public function effectiveStatus(): string
    {
        if ($this->subscription_status === 'active' && ! $this->isActive()) {
            return 'expired';
        }

        return $this->subscription_status;
    }
}
