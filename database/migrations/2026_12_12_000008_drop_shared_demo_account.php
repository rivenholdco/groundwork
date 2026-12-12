<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Every visitor now gets a private copy of the demo instead of one shared account.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('is_demo', true)->delete();

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_demo');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_demo')->default(false);
        });
    }
};
