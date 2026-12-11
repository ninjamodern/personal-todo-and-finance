<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Category extends Model
{
    protected $fillable = [
        'name',
        'type',
        'color',
        'exclude_from_budget',
    ];

    protected function casts(): array
    {
        return [
            'exclude_from_budget' => 'boolean',
        ];
    }

    public function scopeTodo(Builder $query): Builder
    {
        return $query->where('type', 'todo');
    }

    public function scopeHabit(Builder $query): Builder
    {
        return $query->where('type', 'habit');
    }

    public function scopeExpense(Builder $query): Builder
    {
        return $query->where('type', 'expense');
    }

    public function scopeIncome(Builder $query): Builder
    {
        return $query->where('type', 'income');
    }

    public function scopeFinance(Builder $query): Builder
    {
        return $query->whereIn('type', ['expense', 'income']);
    }

    public function todos(): HasMany
    {
        return $this->hasMany(Todo::class);
    }

    public function habits(): HasMany
    {
        return $this->hasMany(Habit::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function budget(): HasOne
    {
        return $this->hasOne(CategoryBudget::class);
    }
}
