<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('karaoke_songs', function (Blueprint $table) {
            $table->string('genre', 50)->nullable()->after('artist');
        });
    }

    public function down(): void
    {
        Schema::table('karaoke_songs', function (Blueprint $table) {
            $table->dropColumn('genre');
        });
    }
};
