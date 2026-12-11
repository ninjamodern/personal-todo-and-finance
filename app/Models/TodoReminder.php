<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TodoReminder extends Model
{
    protected $fillable = [
        'todo_id',
        'label',
        'remind_at',
        'is_default',
        'status',
        'sent_at',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'remind_at' => 'datetime',
            'is_default' => 'boolean',
            'sent_at' => 'datetime',
        ];
    }

    public function todo(): BelongsTo
    {
        return $this->belongsTo(Todo::class);
    }
}
