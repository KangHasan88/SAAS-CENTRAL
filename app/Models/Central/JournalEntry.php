<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class JournalEntry extends Model
{
    protected $table = 'central_journal_entries';

    protected $fillable = ['number', 'posted_on', 'source', 'sourceable_type', 'sourceable_id', 'memo', 'status'];

    protected function casts(): array
    {
        return ['posted_on' => 'immutable_date'];
    }

    public function sourceable(): MorphTo
    {
        return $this->morphTo();
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function debitCents(): int
    {
        return (int) $this->lines->sum('debit_cents');
    }

    public function creditCents(): int
    {
        return (int) $this->lines->sum('credit_cents');
    }

    public function isBalanced(): bool
    {
        return $this->debitCents() === $this->creditCents();
    }
}
