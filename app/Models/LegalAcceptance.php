<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Immutable, append-only record of a user accepting a document version.
 * The app layer can only INSERT: update() / delete() throw.
 */
class LegalAcceptance extends Model
{
    public const UPDATED_AT = null;
    public const CREATED_AT = null;

    public const GUARDIAN_CONSENT = 'guardian_consent';

    protected $fillable = ['user_id', 'document_slug', 'document_version', 'locale', 'accepted_at', 'ip_address', 'user_agent'];

    protected function casts(): array
    {
        return ['accepted_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('legal_acceptances is append-only.'));
        static::deleting(fn () => throw new LogicException('legal_acceptances is append-only.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
