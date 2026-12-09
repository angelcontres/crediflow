<?php

namespace App\Models;

use App\Enums\LoanStatus;
use App\Enums\RiskTier;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LoanApplication extends Model
{
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'reference_code',
        'applicant_id',
        'credit_product_id',
        'assigned_to',
        'requested_amount',
        'term_months',
        'interest_rate',
        'estimated_monthly_payment',
        'purpose',
        'status',
        'risk_score',
        'risk_tier',
        'scoring_breakdown',
        'status_changed_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_amount' => 'decimal:2',
            'term_months' => 'integer',
            'interest_rate' => 'decimal:2',
            'estimated_monthly_payment' => 'decimal:2',
            'status' => LoanStatus::class,
            'risk_score' => 'integer',
            'risk_tier' => RiskTier::class,
            'scoring_breakdown' => 'array',
            'status_changed_at' => 'datetime',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function creditProduct(): BelongsTo
    {
        return $this->belongsTo(CreditProduct::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function disbursement(): HasOne
    {
        return $this->hasOne(Disbursement::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(LoanPayment::class)->orderBy('installment_number');
    }

    public function workflowLogs(): MorphMany
    {
        return $this->morphMany(WorkflowLog::class, 'loggable')->latest('created_at')->latest('id');
    }

    public function scopeStatus(Builder $query, LoanStatus|string $status): Builder
    {
        $value = $status instanceof LoanStatus ? $status->value : $status;

        return $query->where('status', $value);
    }

    public function scopeHighRisk(Builder $query): Builder
    {
        return $query->where('risk_tier', RiskTier::HIGH->value);
    }
}
