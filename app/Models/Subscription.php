<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'status', 'start_at', 'end_at', 'amount'];

    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'end_at' => 'datetime', 'amount' => 'decimal:2'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && ($this->end_at === null || $this->end_at->isFuture());
    }

    public function effectiveStatus(): string
    {
        return ($this->status === 'active' && ! $this->isActive()) ? 'expired' : $this->status;
    }
}
