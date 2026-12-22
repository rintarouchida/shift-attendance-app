<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_week_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->timestamps();
            $table->index(['shift_week_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_availabilities');
    }
};
