<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eav_attributes_translations', function (Blueprint $table): void {
            $table->unsignedInteger('parent_id');
            $table->string('locale', 2);
            $table->string('name', 255)->nullable()->default('');
            $table->text('description')->nullable()->default('');
            $table->text('admin_notice')->nullable()->default('');

            $table->unique(['locale', 'parent_id']);
            $table->index('name');

            $table->foreign('parent_id')
                ->references('id')
                ->on('eav_attributes')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eav_attributes_translations');
    }
};
