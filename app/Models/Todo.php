<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Todo extends Model
{
    public const PRIORITIES = [
        'high' => 'Tinggi',
        'medium' => 'Sedang',
        'low' => 'Rendah',
    ];

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'description',
        'priority',
        'due_at',
        'is_completed',
        'completed_at',
        'google_event_id',
        'synced_at',
        'sync_error',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
            'synced_at' => 'datetime',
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

    public function reminders(): HasMany
    {
        return $this->hasMany(TodoReminder::class)->orderBy('remind_at');
    }

    public function isOverdue(): bool
    {
        return ! $this->is_completed && $this->due_at !== null && $this->due_at->isPast();
    }

    public function priorityLabel(): string
    {
        return self::PRIORITIES[$this->priority] ?? 'Sedang';
    }

    public function priorityBadgeClass(): string
    {
        return match ($this->priority) {
            'high' => 'bg-rose-100 text-rose-700 ring-1 ring-inset ring-rose-200',
            'low' => 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200',
            default => 'bg-amber-100 text-amber-800 ring-1 ring-inset ring-amber-200',
        };
    }

    public function calendarTitle(): string
    {
        return $this->is_completed ? '[✓] '.$this->title : $this->title;
    }
}
