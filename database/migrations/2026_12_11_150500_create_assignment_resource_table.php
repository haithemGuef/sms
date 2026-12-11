<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignment_resource', function (Blueprint $table) {
            $table->char('assignment_id', 36);
            $table->char('resource_id', 36);
            $table->primary(['assignment_id', 'resource_id']);
            $table->index('resource_id', 'assignment_resource_resource_idx');
            $table->foreign('assignment_id', 'assignment_resource_assignment_fk')->references('assignment_id')->on('assignment');
            $table->foreign('resource_id', 'assignment_resource_resource_fk')->references('resource_id')->on('digital_resource');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_resource');
    }
};
