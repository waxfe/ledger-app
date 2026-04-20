<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    protected $fillable = ['date', 'description'];

    protected $casts = ['date' => 'date',];

    protected function journalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }
}
