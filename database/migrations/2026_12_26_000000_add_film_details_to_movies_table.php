<?php

/**
 * What the film page tells beside the title: the original title, the country and the cast. "media" names the entry of
 * database/data/films.json that holds the film's pictures and its recording (App\Support\FilmMedia). Every column may
 * stay empty, so films added earlier or by an administrator keep working without them.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->string('original_title', 255)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('starring', 255)->nullable();
            $table->string('media', 64)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->dropIndex(['media']);
            $table->dropColumn(['original_title', 'country', 'starring', 'media']);
        });
    }
};
