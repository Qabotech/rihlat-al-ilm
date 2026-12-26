<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A child enrolled at the academy. The parent/guardian logs in as `user`.
 * Progress = `current_level` on the enrolled `course` + attended sessions.
 */
class Student extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'teacher_id', 'course_id', 'child_name', 'child_dob', 'current_level'];

    protected function casts(): array
    {
        return ['child_dob' => 'date', 'current_level' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** Every course the student takes, each at its own level. */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class)->orderBy('id');
    }

    /**
     * The main course (course_id / current_level) is always one of the
     * enrollments: saving the student keeps that enrollment in step.
     */
    protected static function booted(): void
    {
        static::saved(function (Student $student) {
            if ($student->course_id && ($student->wasChanged(['course_id', 'current_level']) || $student->wasRecentlyCreated)) {
                Enrollment::updateOrCreate(
                    ['student_id' => $student->id, 'course_id' => $student->course_id],
                    ['current_level' => $student->current_level ?: 1]
                );
            }
        });
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class)->latest('id');
    }

    public function latestSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('paid_at');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ClassSession::class)->orderByDesc('held_at');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class)->latest('issued_at');
    }

    /**
     * Visibility scope used by EVERY staff query: teachers only ever see their
     * own students; the super-admin sees everyone.
     */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $q;
        }
        if ($user->isTeacher()) {
            return $q->where('teacher_id', $user->id);
        }

        return $q->where('user_id', $user->id);
    }

    /** Active = latest subscription is active and not past its end date. */
    public function hasActiveSubscription(): bool
    {
        $sub = $this->latestSubscription;

        return $sub !== null && $sub->isActive();
    }

    public function subscriptionStatus(): string
    {
        return $this->latestSubscription?->effectiveStatus() ?? 'pending';
    }

    public function totalPaid(): float
    {
        return (float) $this->payments()->whereNotNull('confirmed_at')->sum('amount');
    }
}
