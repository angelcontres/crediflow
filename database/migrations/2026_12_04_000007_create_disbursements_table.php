<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disbursements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('loan_application_id')->unique()->constrained('loan_applications')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('channel', 40);
            $table->string('destination_account', 80);
            $table->string('transaction_reference', 80)->unique();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disbursed_at');
            $table->timestamps();

            $table->index(['tenant_id', 'disbursed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disbursements');
    }
};
