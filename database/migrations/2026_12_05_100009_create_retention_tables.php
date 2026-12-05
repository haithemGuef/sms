<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_retention_rule', function (Blueprint $table) {
            $table->char('rule_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->string('category', 64);
            $table->string('retention_period', 64)->nullable()->comment('Empty until policy sets the duration.');
            $table->boolean('legal_hold')->default(false);
            $table->string('policy_reference')->nullable();
            $table->date('effective_from')->nullable();
            $table->string('expiry_action', 64)->nullable();
            $table->enum('status', ['draft', 'active'])->default('draft');
            $table->unique('category', 'data_retention_category_key');
        });
        $this->check('data_retention_rule', 'retention_active_has_authority', "status <> 'active' OR (policy_reference IS NOT NULL AND effective_from IS NOT NULL)");
    }

    public function down(): void
    {
        Schema::dropIfExists('data_retention_rule');
    }

    private function check(string $table, string $name, string $expression): void
    {
        DB::statement("alter table `{$table}` add constraint `{$name}` check ({$expression})");
    }
};
