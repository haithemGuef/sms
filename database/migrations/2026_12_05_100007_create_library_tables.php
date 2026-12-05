<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resource_category', function (Blueprint $table) {
            $table->char('category_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->string('name', 128);
            $table->unique('name', 'resource_category_name_key');
        });

        Schema::create('digital_resource', function (Blueprint $table) {
            $table->char('resource_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->string('title');
            $table->string('file_reference', 512);
            $table->text('rights_metadata')->nullable();
            $table->string('visibility', 128);
            $table->enum('status', ['draft', 'verified', 'published', 'withdrawn']);
            $table->dateTime('ministry_verified_at', 6)->nullable();
            $table->dateTime('rights_verified_at', 6)->nullable();
            $table->dateTime('published_at', 6)->nullable();
            $table->index('status', 'digital_resource_status_idx');
        });

        Schema::create('digital_resource_category', function (Blueprint $table) {
            $table->char('resource_id', 36);
            $table->char('category_id', 36);
            $table->primary(['resource_id', 'category_id']);
            $table->index('category_id', 'digital_resource_category_category_idx');
            $table->foreign('resource_id', 'digital_resource_category_resource_fk')->references('resource_id')->on('digital_resource');
            $table->foreign('category_id', 'digital_resource_category_category_fk')->references('category_id')->on('resource_category');
        });

        Schema::create('ministry_resource_check', function (Blueprint $table) {
            $table->char('check_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('resource_id', 36);
            $table->string('official_reference');
            $table->char('verified_by_profile_id', 36);
            $table->enum('check_status', ['pending', 'passed', 'failed']);
            $table->index(['resource_id', 'check_status'], 'ministry_resource_check_resource_idx');
            $table->index('verified_by_profile_id', 'ministry_resource_check_verifier_idx');
            $table->foreign('resource_id', 'ministry_resource_check_resource_fk')->references('resource_id')->on('digital_resource');
            $table->foreign('verified_by_profile_id', 'ministry_resource_check_verifier_fk')->references('profile_id')->on('library_manager');
        });

        Schema::create('resource_rights_check', function (Blueprint $table) {
            $table->char('rights_check_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('resource_id', 36);
            $table->char('verified_by_profile_id', 36);
            $table->enum('check_status', ['pending', 'passed', 'failed']);
            $table->index(['resource_id', 'check_status'], 'resource_rights_check_resource_idx');
            $table->index('verified_by_profile_id', 'resource_rights_check_verifier_idx');
            $table->foreign('resource_id', 'resource_rights_check_resource_fk')->references('resource_id')->on('digital_resource');
            $table->foreign('verified_by_profile_id', 'resource_rights_check_verifier_fk')->references('profile_id')->on('library_manager');
        });
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ([
            'resource_rights_check', 'ministry_resource_check', 'digital_resource_category',
            'digital_resource', 'resource_category',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
    }
};
