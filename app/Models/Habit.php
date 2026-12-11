<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Habit extends Model
{
    public const DAY_NAMES = [
        1 => 'Sen',
        2 => 'Sel',
        3 => 'Rab',
        4 => 'Kam',
        5 => 'Jum',
        6 => 'Sab',
        7 => 'Min',
    ];

    protected $fillable = [
        'user_id',
        'category_id',
        'name',
        'description',
        'schedule_days',
        'reminder_time',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'schedule_days' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(HabitLog::class);
    }

    public function normalizedDays(): array
    {
        $days = array_map('intval', $this->schedule_days ?? [1, 2, 3, 4, 5, 6, 7]);
        sort($days);

        return array_values(array_unique(array_filter($days, fn (int $d) => $d >= 1 && $d <= 7)));
    }

    public function isScheduledFor(Carbon $date): bool
    {
        return in_array($date->dayOfWeekIso, $this->normalizedDays(), true);
    }

    public function scheduleLabel(): string
    {
        $days = $this->normalizedDays();

        if ($days === [1, 2, 3, 4, 5, 6, 7]) {
            return 'Setiap Hari';
        }

        if ($days === [1, 2, 3, 4, 5]) {
            return 'Senin – Jumat';
        }

        if ($days === [6, 7]) {
            return 'Akhir Pekan';
        }

        return implode(', ', array_map(fn (int $d) => self::DAY_NAMES[$d] ?? '', $days));
    }

    public function completedDateSet(): array
    {
        $logs = $this->relationLoaded('logs')
            ? $this->logs
            : $this->logs()->get(['log_date']);

        $set = [];
        foreach ($logs as $log) {
            $set[$log->log_date->toDateString()] = true;
        }

        return $set;
    }

    public function isCompletedOn(Carbon $date): bool
    {
        $set = $this->completedDateSet();

        return isset($set[$date->toDateString()]);
    }

    public function currentStreak(?Carbon $referenceDate = null): int
    {
        $today = ($referenceDate ?? now())->copy()->startOfDay();
        $completed = $this->completedDateSet();
        $days = $this->normalizedDays();

        if (empty($days)) {
            return 0;
        }

        $streak = 0;
        $cursor = $today->copy();

        // If today is scheduled and not yet checked, start streak count from yesterday
        if (in_array($cursor->dayOfWeekIso, $days, true) && ! isset($completed[$cursor->toDateString()])) {
            $cursor->subDay();
        }

        for ($i = 0; $i < 365; $i++) {
            if (! in_array($cursor->dayOfWeekIso, $days, true)) {
                $cursor->subDay();

                continue;
            }

            if (isset($completed[$cursor->toDateString()])) {
                $streak++;
                $cursor->subDay();
            } else {
                break;
            }
        }

        return $streak;
    }

    public function bestStreak(): int
    {
        $completedDates = array_keys($this->completedDateSet());
        if (empty($completedDates)) {
            return 0;
        }

        sort($completedDates);
        $days = $this->normalizedDays();
        if (empty($days)) {
            return 0;
        }

        $completedSet = array_fill_keys($completedDates, true);
        $cursor = Carbon::parse($completedDates[0])->startOfDay();
        $end = Carbon::parse(end($completedDates))->startOfDay();

        $best = 0;
        $current = 0;

        while ($cursor->lte($end)) {
            if (in_array($cursor->dayOfWeekIso, $days, true)) {
                if (isset($completedSet[$cursor->toDateString()])) {
                    $current++;
                    if ($current > $best) {
                        $best = $current;
                    }
                } else {
                    $current = 0;
                }
            }
            $cursor->addDay();
        }

        return $best;
    }
}
