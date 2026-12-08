<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applicants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('document_number', 40);
            $table->string('full_name');
            $table->string('email');
            $table->string('phone', 40)->nullable();
            $table->decimal('monthly_income', 12, 2);
            $table->decimal('monthly_expenses', 12, 2);
            $table->string('employment_type', 40);
            $table->unsignedSmallInteger('credit_history_months')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'document_number']);
            $table->index(['tenant_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicants');
    }
};
