<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('income_expense_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name');
            $table->enum('account_type', ['cash', 'bank']);
            $table->string('account_number')->nullable();
            $table->string('bank_name')->nullable();
            $table->enum('usable_for', ['income', 'expense', 'both']);
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->date('opening_balance_date');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['school_id', 'usable_for']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('income_expense_accounts');
    }
};
