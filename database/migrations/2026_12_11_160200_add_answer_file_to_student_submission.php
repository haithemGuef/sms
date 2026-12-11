<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_submission', function (Blueprint $table) {
            $table->string('answer_file', 512)->nullable()->after('submitted_at');
        });
    }

    public function down(): void
    {
        Schema::table('student_submission', function (Blueprint $table) {
            $table->dropColumn('answer_file');
        });
    }
};
