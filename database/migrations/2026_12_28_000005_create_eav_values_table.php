<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eav_values', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('attribute_id');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['attribute_id', 'position'], 'eav_values_attribute_position_index');

            $table->foreign('attribute_id')
                ->references('id')
                ->on('eav_attributes')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eav_values');
    }
};
