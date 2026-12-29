<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eav_value_details', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('value_id');
            $table->string('image', 255)->nullable()->default('');
            $table->string('color', 30)->nullable()->default('');

            $table->unique('value_id');
            $table->foreign('value_id')
                ->references('id')
                ->on('eav_values')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eav_value_details');
    }
};
