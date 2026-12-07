<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_contents', function (Blueprint $table) {
            $table->string('site_primary_color', 7)->default('#315847');
            $table->string('site_accent_color', 7)->default('#d69a72');
            $table->string('primary_cta_label', 80)->nullable();
            $table->string('primary_cta_url', 2048)->nullable();
            $table->string('secondary_cta_label', 80)->nullable();
            $table->string('secondary_cta_url', 2048)->nullable();
            $table->string('discord_url', 255)->default('https://discord.vunex.nl');
            $table->string('instagram_url', 255)->nullable();
            $table->string('youtube_url', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('site_contents', function (Blueprint $table) {
            $table->dropColumn([
                'site_primary_color',
                'site_accent_color',
                'primary_cta_label',
                'primary_cta_url',
                'secondary_cta_label',
                'secondary_cta_url',
                'discord_url',
                'instagram_url',
                'youtube_url',
            ]);
        });
    }
};
