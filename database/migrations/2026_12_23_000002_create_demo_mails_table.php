<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** デモ環境でだけ使う。送信したことにしたメールを、画面で見られるように残す。 */
    public function up(): void
    {
        Schema::create('demo_mails', function (Blueprint $table) {
            $table->id();
            $table->text('recipients');
            $table->string('subject');
            $table->mediumText('html');
            $table->dateTime('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_mails');
    }
};
