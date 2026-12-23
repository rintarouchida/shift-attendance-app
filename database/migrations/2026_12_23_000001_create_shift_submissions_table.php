<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** 「出勤できる日なし」の提出と未提出を区別するため、提出したこと自体を記録する。 */
    public function up(): void
    {
        Schema::create('shift_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_week_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->dateTime('submitted_at');
            $table->timestamps();
            $table->unique(['shift_week_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_submissions');
    }
};
