<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('account', function (Blueprint $table) {
            $table->unsignedInteger('session_generation')->default(0);
        });

        Schema::table('attendance_correction', function (Blueprint $table) {
            $table->dateTime('proposed_arrival', 6)->nullable()->after('revised_status');
        });

        Schema::table('payroll_payment', function (Blueprint $table) {
            $table->unique('payroll_id', 'payroll_payment_one');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_payment', function (Blueprint $table) {
            $table->dropUnique('payroll_payment_one');
        });

        Schema::table('attendance_correction', function (Blueprint $table) {
            $table->dropColumn('proposed_arrival');
        });

        Schema::table('account', function (Blueprint $table) {
            $table->dropColumn('session_generation');
        });
    }
};
