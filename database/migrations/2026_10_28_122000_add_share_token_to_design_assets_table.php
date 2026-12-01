<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('design_assets', function (Blueprint $table) {
            $table->string('share_token', 64)->nullable()->unique()->after('file_name');
        });

        // Populate existing assets with unique tokens using Query Builder
        // (avoids Eloquent global scopes like SoftDeletes before later migrations run)
        DB::table('design_assets')->select('id')->orderBy('id')->chunk(100, function ($assets) {
            foreach ($assets as $asset) {
                DB::table('design_assets')
                    ->where('id', $asset->id)
                    ->update(['share_token' => Str::random(32)]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('design_assets', function (Blueprint $table) {
            $table->dropColumn('share_token');
        });
    }
};

