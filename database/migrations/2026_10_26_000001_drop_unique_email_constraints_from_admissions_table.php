<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * father_email/mother_email were unique, which breaks two legitimate
     * cases: (1) the same parent submitting separate admission applications
     * for siblings with the same email, and (2) any applicant leaving the
     * (nullable) email blank -- an empty string isn't NULL, so a unique
     * index treats every blank submission as a duplicate of the last one,
     * permanently failing the public Admission Form's submit step with
     * "Something went wrong" for anyone who hits it after the first blank
     * submission.
     */
    public function up(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            $table->dropUnique('admissions_father_email_unique');
            $table->dropUnique('admissions_mother_email_unique');
        });
    }

    public function down(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            $table->unique('father_email');
            $table->unique('mother_email');
        });
    }
};
