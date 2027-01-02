<?php

use App\Cms\Forms\FormSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('name', 120);
            $table->json('steps')->nullable();
            $table->json('settings')->nullable();
            $table->json('style')->nullable();
            $table->timestamps();
        });

        Schema::table('form_submissions', function (Blueprint $table) {
            $table->foreignId('form_id')->nullable()->after('id')->constrained('forms')->nullOnDelete();
            $table->json('data')->nullable()->after('message');
        });

        // Saytda turgan aloqa bloklari shu formani ko'rsatadi: maydonlari eskisi bilan bir xil.
        $form = FormSchema::template('contact');
        DB::table('forms')->insert([
            'key' => FormSchema::STANDARD, 'name' => 'Aloqa formasi',
            'steps' => json_encode($form['steps'], JSON_UNESCAPED_UNICODE), 'settings' => json_encode($form['settings'], JSON_UNESCAPED_UNICODE), 'style' => '[]',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('form_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('form_id');
            $table->dropColumn('data');
        });
        Schema::dropIfExists('forms');
    }
};
