<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eav_value_details_translations', function (Blueprint $table): void {
            $table->unsignedInteger('parent_id');
            $table->string('locale', 2);
            $table->text('info')->nullable()->default('');
            $table->string('href', 255)->nullable()->default('');

            $table->unique(['locale', 'parent_id']);

            $table->foreign('parent_id')
                ->references('id')
                ->on('eav_value_details')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eav_value_details_translations');
    }
};
