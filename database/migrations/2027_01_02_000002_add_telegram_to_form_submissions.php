<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_submissions', function (Blueprint $table) {
            $table->json('telegram')->nullable();
            $table->timestamp('telegram_next_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('form_submissions', function (Blueprint $table) {
            $table->dropIndex(['telegram_next_at']);
            $table->dropColumn(['telegram', 'telegram_next_at']);
        });
    }
};
