<?php

namespace App\Models;

use Database\Factories\ServiceCallAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $service_id
 * @property int $mras_user_id
 * @property Carbon|null $started_at
 * @property Carbon|null $ended_at
 * @property int $attempt
 * @property Carbon|null $start_call_date
 * @property Carbon|null $end_call_date
 * @property bool $is_final
 * @property string|null $call_result
 * @property int|null $category_id
 * @property Carbon|null $call_back_or_schedule_date
 * @property string|null $remarks
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'service_id',
    'mras_user_id',
    'started_at',
    'ended_at',
    'attempt',
    'start_call_date',
    'end_call_date',
    'is_final',
    'call_result',
    'category_id',
    'call_back_or_schedule_date',
    'remarks',
])]
class ServiceCallAttempt extends Model
{
    /** @use HasFactory<ServiceCallAttemptFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'start_call_date' => 'datetime',
            'end_call_date' => 'datetime',
            'call_back_or_schedule_date' => 'date',
            'is_final' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function mrasUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mras_user_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function subResultCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function durationInSeconds(): int
    {
        $startedAt = $this->start_call_date ?? $this->started_at;
        $endedAt = $this->end_call_date ?? $this->ended_at ?? now();

        if (! $startedAt) {
            return 0;
        }

        return (int) $startedAt->diffInSeconds($endedAt);
    }

    public function durationForHumans(): string
    {
        $seconds = $this->durationInSeconds();
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $remainingSeconds = $seconds % 60;

        return sprintf('%02d:%02d:%02d', $hours, $minutes, $remainingSeconds);
    }

    public function attemptLabel(): string
    {
        return match ($this->attempt) {
            1 => '1st attempt',
            2 => '2nd attempt',
            3 => '3rd attempt',
            default => "{$this->attempt}th attempt",
        };
    }
}
