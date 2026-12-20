<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * A random, unguessable token for each card's public link. Card ids are sequential,
 * so they can't be used in a link that's meant to be shared.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->string('share_token', 64)->nullable()->unique()->after('id');
        });

        // Give existing cards a link too, so cards already sent can be viewed.
        DB::table('cards')->whereNull('share_token')->orderBy('id')->chunkById(500, function ($cards) {
            foreach ($cards as $card) {
                DB::table('cards')->where('id', $card->id)->update(['share_token' => Str::random(40)]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->dropUnique(['share_token']);
            $table->dropColumn('share_token');
        });
    }
};
