<?php

use App\Cms\Content\Search;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entry_translations', function (Blueprint $table) {
            $table->string('search_title')->nullable();
            $table->mediumText('search_text')->nullable();
        });
        // Oldin yozilganlari ham darhol topilsin. Yangilangan vaqti o'zgarmaydi.
        DB::table('entry_translations')->select(['id', 'title', 'excerpt', 'blocks', 'fields', 'seo'])->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                $list = fn (string $key) => json_decode((string) $row->$key, true) ?: [];
                DB::table('entry_translations')->where('id', $row->id)->update(Search::index((string) $row->title, $row->excerpt, $list('blocks'), $list('fields'), $list('seo')));
            }
        });
    }

    public function down(): void
    {
        Schema::table('entry_translations', function (Blueprint $table) {
            $table->dropColumn(['search_title', 'search_text']);
        });
    }
};
