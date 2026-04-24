<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    protected $fillable = ['name', 'code', 'type', 'is_active'];

    protected $casts = ['is_active' => 'boolean',];

    public function journalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }

    public function getAccountTypeLabelAttribute(): string
    {
        // Проверяем, есть ли тип
        if ($this->type === null) {
            return '';
        }

        return match ($this->type) {
            'asset' => 'Актив',
            'liability' => 'Пассив',
            'equity' => 'Капитал',
            'revenue' => 'Доход',
            'expense' => 'Расход',
            default => $this->type,
        };
    }

    // Виртуальные поля для отчета
    protected $appends = ['account_type_label'];

    public float $opening_debit = 0;
    public float $opening_credit = 0;
    public float $turnover_debit = 0;
    public float $turnover_credit = 0;
    public float $closing_debit = 0;
    public float $closing_credit = 0;
}