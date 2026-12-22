<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staffing_requirements', function (Blueprint $table) {
            $table->id();
            // 0 = 日曜 〜 6 = 土曜（Carbon の dayOfWeek に合わせる）
            $table->unsignedTinyInteger('day_of_week');
            $table->unsignedTinyInteger('hour');
            $table->unsignedTinyInteger('required_count');
            $table->timestamps();
            $table->unique(['day_of_week', 'hour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staffing_requirements');
    }
};
