<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['school_class', 'subject_coefficient', 'assessment_weight_rule'] as $table) {
            DB::statement("alter table `{$table}` modify `education_level` enum('primary', 'middle', 'secondary', '1AM', '2AM', '3AM', '4AM') not null");
        }
    }

    public function down(): void
    {
        foreach (['school_class', 'subject_coefficient', 'assessment_weight_rule'] as $table) {
            DB::statement("alter table `{$table}` modify `education_level` enum('primary', 'middle', 'secondary') not null");
        }
    }
};
