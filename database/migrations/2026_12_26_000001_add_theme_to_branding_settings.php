<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the choice between the Vunex and the neutral look. The former green
 * defaults were stored when a form was saved; they follow the new look, while
 * colours an admin picked are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branding_settings', function (Blueprint $table) {
            $table->string('theme', 20)->default('vunex')->after('id');
        });

        DB::table('branding_settings')->whereIn(DB::raw('LOWER(accent_color)'), ['#bd654b'])->update(['accent_color' => null]);
        DB::table('branding_settings')->whereIn(DB::raw('LOWER(sidebar_color)'), ['#19382e', '#25292f'])->update(['sidebar_color' => null]);
        DB::table('site_contents')->whereIn(DB::raw('LOWER(site_primary_color)'), ['#315847'])->update(['site_primary_color' => '#7b4526']);
        DB::table('site_contents')->whereIn(DB::raw('LOWER(site_accent_color)'), ['#d69a72'])->update(['site_accent_color' => '#fdc91f']);

        Cache::forget('branding_settings:'.(tenant()?->getTenantKey() ?? 'central'));
    }

    public function down(): void
    {
        Schema::table('branding_settings', function (Blueprint $table) {
            $table->dropColumn('theme');
        });
    }
};
