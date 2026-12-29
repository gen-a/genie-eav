<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eav_sets', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('position')->default(0);
            $table->string('code', 36)->nullable()->default('');
            $table->timestamps();

            $table->index('position');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eav_sets');
    }
};
