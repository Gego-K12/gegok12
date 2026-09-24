<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('income_expense_transactions', function (Blueprint $table) {
            $table->enum('party_type', ['staff', 'student', '3rdparty', 'generic'])->default('generic')->after('category_id');
            $table->unsignedBigInteger('party_id')->nullable()->after('party_type');
        });
    }

    public function down(): void
    {
        Schema::table('income_expense_transactions', function (Blueprint $table) {
            $table->dropColumn(['party_type', 'party_id']);
        });
    }
};
