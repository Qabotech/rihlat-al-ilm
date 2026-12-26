<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * A login account. Three roles:
 *  - student : parent/guardian acting for a child
 *  - teacher : instructor scoped to their own students
 *  - admin   : super-admin with full visibility and control
 * Every role uses the bilingual (Arabic / English) UI; users.locale holds the choice.
 */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_STUDENT = 'student';
    public const ROLE_TEACHER = 'teacher';
    public const ROLE_ADMIN = 'admin';

    public const LOCALES = ['ar', 'en'];

    protected $fillable = ['name', 'email', 'password', 'role', 'phone', 'locale'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // ---- Role helpers --------------------------------------------------------

    public function isStudent(): bool
    {
        return $this->role === self::ROLE_STUDENT;
    }

    public function isTeacher(): bool
    {
        return $this->role === self::ROLE_TEACHER;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /** Teacher or super-admin (the staff panel). */
    public function isStaff(): bool
    {
        return $this->isTeacher() || $this->isAdmin();
    }

    /** Locale used for this user's UI, API messages and documents (all roles are bilingual). */
    public function effectiveLocale(): string
    {
        return in_array($this->locale, self::LOCALES, true) ? $this->locale : 'ar';
    }

    // ---- Relations -----------------------------------------------------------

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function teacherProfile(): HasOne
    {
        return $this->hasOne(TeacherProfile::class);
    }

    /** Students owned by this teacher. */
    public function taughtStudents(): HasMany
    {
        return $this->hasMany(Student::class, 'teacher_id');
    }

    public function legalAcceptances(): HasMany
    {
        return $this->hasMany(LegalAcceptance::class);
    }

    /** Teacher's platform subscription is currently active. */
    public function hasActiveTeacherSubscription(): bool
    {
        return (bool) $this->teacherProfile?->isActive();
    }
}
