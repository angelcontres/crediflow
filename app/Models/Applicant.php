<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Applicant extends Model
{
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'document_number',
        'full_name',
        'email',
        'phone',
        'monthly_income',
        'monthly_expenses',
        'employment_type',
        'credit_history_months',
    ];

    protected function casts(): array
    {
        return [
            'monthly_income' => 'decimal:2',
            'monthly_expenses' => 'decimal:2',
            'credit_history_months' => 'integer',
        ];
    }

    public function loanApplications(): HasMany
    {
        return $this->hasMany(LoanApplication::class);
    }

    public function netMonthlyIncome(): float
    {
        return max(0.0, (float) $this->monthly_income - (float) $this->monthly_expenses);
    }
}
