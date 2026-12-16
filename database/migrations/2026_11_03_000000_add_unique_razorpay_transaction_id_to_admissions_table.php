<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A Razorpay payment id may back at most one admission -- without this a
     * single successful payment could be replayed to mark any number of
     * applications as paid. NULLs (offline / unpaid applications) are not
     * affected by the unique index.
     */
    public function up(): void
    {
        $duplicates = DB::table('admissions')
            ->whereNotNull('razorpay_transaction_id')
            ->groupBy('razorpay_transaction_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('razorpay_transaction_id');

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'Cannot add unique index: admissions share razorpay_transaction_id values ('
                .$duplicates->implode(', ')
                .'). Review these (possible payment replay) and clear the duplicates first.'
            );
        }

        Schema::table('admissions', function (Blueprint $table) {
            $table->unique('razorpay_transaction_id');
        });
    }

    public function down(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            $table->dropUnique(['razorpay_transaction_id']);
        });
    }
};
