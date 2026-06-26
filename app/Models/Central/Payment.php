<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $table = 'central_payments';

    protected $fillable = [
        'tenant_id', 'invoice_id', 'reference', 'status', 'method', 'amount_cents',
        'currency', 'received_at', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'received_at' => 'immutable_datetime',
            'metadata' => 'array',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function withholdingTaxCents(): int
    {
        return (int) data_get($this->metadata, 'withholding_tax_cents', 0);
    }

    public function settlementCents(): int
    {
        return $this->amount_cents + $this->withholdingTaxCents();
    }
}
