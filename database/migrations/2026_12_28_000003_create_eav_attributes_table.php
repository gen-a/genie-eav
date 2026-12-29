<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eav_attributes', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('set_id');
            $table->unsignedInteger('position')->default(0);
            $table->string('code', 36)->nullable()->default('');
            $table->text('validator')->nullable()->default('');
            $table->string('cast_type', 36)->nullable()->default('');
            $table->string('access_modifier', 36)->nullable()->default('public');
            $table->string('sort_order', 36)->nullable()->default('name');
            $table->string('unit', 36)->nullable()->default('');
            $table->boolean('is_primary')->default(false)->nullable();
            $table->boolean('is_uni_lang')->default(false)->nullable();
            $table->timestamps();

            $table->index(['set_id', 'position'], 'eav_attributes_set_position_index');
            $table->index('is_primary');

            $table->foreign('set_id')
                ->references('id')
                ->on('eav_sets')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eav_attributes');
    }
};
