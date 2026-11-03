<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            $table->string('father_sub_occupation')->nullable()->after('father_occupation');
            $table->string('mother_sub_occupation')->nullable()->after('mother_occupation');
        });
    }

    public function down(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            $table->dropColumn(['father_sub_occupation', 'mother_sub_occupation']);
        });
    }
};
