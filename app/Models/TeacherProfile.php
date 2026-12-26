<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A teacher's platform subscription (managed by the super-admin) and their
 * public join code, which parents enter (or scan as a QR code) when signing up.
 */
class TeacherProfile extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'code', 'subscription_status', 'subscription_expires_at'];

    /** Code alphabet without look-alikes (0/O, 1/I/L). */
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    protected static function booted(): void
    {
        static::creating(function (TeacherProfile $p) {
            $p->code ??= static::newCode();
        });
    }

    /** A fresh, unused 6-character code such as "K7QM4P". */
    public static function newCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }

    /** Accepts what people type: lower case, spaces and dashes are ignored. */
    public static function normalize(?string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
    }

    /** The teacher (user) owning a code, or null. */
    public static function teacherForCode(?string $code): ?User
    {
        $code = static::normalize($code);
        if ($code === '') {
            return null;
        }

        return static::query()->where('code', $code)->first()?->user()->where('role', User::ROLE_TEACHER)->first();
    }

    /** Link that pre-fills the code on the sign-up form (encoded in the QR code). */
    public function joinUrl(): string
    {
        return rtrim(config('app.url'), '/').'/register?teacher='.$this->code;
    }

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
