<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workspace extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'invite_code',
        'mode',
    ];

    /**
     * Check whether this workspace is configured for individual (single-person) use.
     */
    public function isSolo(): bool
    {
        return ($this->mode ?? 'couple') === 'solo';
    }

    /**
     * Check whether this workspace is configured for shared (couple) use.
     */
    public function isCouple(): bool
    {
        return ! $this->isSolo();
    }

    /**
     * Maximum allowed members for this workspace mode.
     */
    public function maxMembers(): int
    {
        return $this->isSolo() ? 1 : 2;
    }

    /**
     * Users associated with this workspace.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workspace_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Transactions belonging to this workspace.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Categories in this workspace.
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    /**
     * Accounts in this workspace.
     */
    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    /**
     * Installment groups in this workspace.
     */
    public function installmentGroups(): HasMany
    {
        return $this->hasMany(InstallmentGroup::class);
    }

    /**
     * Recurring transaction rules in this workspace.
     */
    public function recurringTransactions(): HasMany
    {
        return $this->hasMany(RecurringTransaction::class);
    }
}
