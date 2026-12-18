<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CounterpartyRelation extends Model
{
    use HasFactory;

    protected $table = 'counterparty_relations';

    protected $fillable = [
        'counterparty_id',
        'related_counterparty_id',
        'relation_type',
        'note',
    ];

    public function counterparty(): BelongsTo
    {
        return $this->belongsTo(Counterparty::class, 'counterparty_id');
    }

    public function relatedCounterparty(): BelongsTo
    {
        return $this->belongsTo(Counterparty::class, 'related_counterparty_id');
    }
}