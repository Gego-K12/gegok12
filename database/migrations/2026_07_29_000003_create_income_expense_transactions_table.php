<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('income_expense_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->unsignedInteger('academic_year_id');
            $table->enum('type', ['income', 'expense', 'transfer']);
            $table->foreignId('account_id')->constrained('income_expense_accounts')->cascadeOnDelete();
            $table->foreignId('to_account_id')->nullable()->constrained('income_expense_accounts')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('income_expense_categories')->setOnDelete('set null');
            $table->decimal('amount', 12, 2);
            $table->date('transaction_date');
            $table->string('party_name')->nullable();
            $table->enum('payment_method', ['cash', 'cheque', 'bank_transfer', 'upi', 'other']);
            $table->string('reference_number')->nullable();
            $table->string('cheque_number')->nullable();
            $table->text('description')->nullable();
            $table->string('attachment')->nullable();
            $table->string('source_module')->nullable();
            $table->unsignedInteger('created_by');
            $table->unsignedInteger('updated_by');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['school_id', 'type', 'transaction_date'], 'idx_school_type_date');
            $table->index(['account_id', 'transaction_date'], 'idx_account_date');
            $table->index(['category_id', 'type'], 'idx_category_type');

            // Add foreign key constraints for integer IDs
            $table->foreign('academic_year_id')->references('id')->on('academic_years')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('income_expense_transactions');
    }
};
