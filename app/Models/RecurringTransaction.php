<?php

namespace App\Models;

use App\Models\Scopes\WorkspaceScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([WorkspaceScope::class])]
#[Fillable([
    'workspace_id',
    'user_id',
    'category_id',
    'account_id',
    'description',
    'amount',
    'type',
    'payment_method',
    'frequency',
    'day_of_month',
    'start_date',
    'end_date',
    'next_run_date',
    'auto_mark_paid',
    'is_active',
])]
class RecurringTransaction extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'day_of_month' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'next_run_date' => 'date',
            'auto_mark_paid' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Formatted amount in Brazilian Reais.
     */
    public function getFormattedAmountAttribute(): string
    {
        return 'R$ '.number_format((float) $this->amount, 2, ',', '.');
    }

    /**
     * Human-readable frequency label in Portuguese.
     */
    public function getFrequencyLabelAttribute(): string
    {
        return match ($this->frequency) {
            'weekly' => 'Semanal',
            'yearly' => 'Anual',
            default => 'Mensal',
        };
    }

    /**
     * Monthly equivalent value for recurring summary metrics.
     */
    public function getMonthlyEquivalentAttribute(): float
    {
        $amount = (float) $this->amount;

        return match ($this->frequency) {
            'weekly' => round($amount * 4.3333, 2),
            'yearly' => round($amount / 12, 2),
            default => $amount,
        };
    }
}
