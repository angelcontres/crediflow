<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('reference_code', 40);
            $table->foreignId('applicant_id')->constrained('applicants')->cascadeOnDelete();
            $table->foreignId('credit_product_id')->constrained('credit_products')->restrictOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('requested_amount', 12, 2);
            $table->unsignedSmallInteger('term_months');
            $table->decimal('interest_rate', 5, 2);
            $table->decimal('estimated_monthly_payment', 12, 2);
            $table->string('purpose');
            $table->string('status', 32)->default('submitted');
            $table->unsignedSmallInteger('risk_score')->nullable();
            $table->string('risk_tier', 16)->nullable();
            $table->json('scoring_breakdown')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'reference_code']);
            $table->index(['tenant_id', 'status', 'created_at']);
            $table->index(['tenant_id', 'applicant_id']);
            $table->index(['tenant_id', 'assigned_to', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_applications');
    }
};
