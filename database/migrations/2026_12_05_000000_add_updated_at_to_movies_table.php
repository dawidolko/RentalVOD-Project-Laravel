<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gives every film a last-modified date for the sitemap's <lastmod>.
 *
 * Existing rows start from the moment the column is added, the first point
 * from which a change can be known; Eloquent keeps it current from then on.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->timestamp('updated_at')->nullable();
        });

        DB::table('movies')->update(['updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->dropColumn('updated_at');
        });
    }
};
