<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteContent extends Model
{
    protected $fillable = [
        'hero_title',
        'hero_text',
        'about_title',
        'about_text',
        'rules_title',
        'rules_text',
        'hero_image_path',
        'unique_image_path',
        'steps_image_path',
        'site_primary_color',
        'site_accent_color',
        'primary_cta_label',
        'primary_cta_url',
        'secondary_cta_label',
        'secondary_cta_url',
        'discord_url',
        'instagram_url',
        'youtube_url',
    ];

    public static function current(): self
    {
        return self::query()->oldest('id')->first() ?? self::create([
            'hero_title' => 'Jouw verhaal begint hier.',
            'hero_text' => 'Ontdek de stad, bouw aan je toekomst en beleef samen een wereld vol mogelijkheden.',
            'about_title' => 'Meer dan een Minecraft-server.',
            'about_text' => 'Een levendige roleplaystad waar jouw keuzes het verschil maken. Ontmoet anderen, ontdek wat bij je past en bouw mee aan het verhaal van onze stad.',
            'rules_title' => 'Samen houden we de stad leuk.',
            'rules_text' => "Behandel elkaar met respect.\nHoud roleplay eerlijk en speel mee met het verhaal.\nLuister naar de aanwijzingen van het team.",
            'site_primary_color' => '#315847',
            'site_accent_color' => '#d69a72',
            'discord_url' => 'https://discord.vunex.nl',
        ]);
    }

    public function primarySiteColor(): string
    {
        return is_string($this->site_primary_color)
            && preg_match('/^#[0-9a-fA-F]{6}$/', $this->site_primary_color)
                ? $this->site_primary_color
                : '#315847';
    }

    public function accentSiteColor(): string
    {
        return is_string($this->site_accent_color)
            && preg_match('/^#[0-9a-fA-F]{6}$/', $this->site_accent_color)
                ? $this->site_accent_color
                : '#d69a72';
    }

    public function primarySiteTextColor(): string
    {
        return $this->contrastingTextColor($this->primarySiteColor());
    }

    public function accentSiteTextColor(): string
    {
        return $this->contrastingTextColor($this->accentSiteColor());
    }

    private function contrastingTextColor(string $color): string
    {
        $channels = array_map(
            fn (string $channel) => hexdec($channel) / 255,
            str_split(substr($color, 1), 2),
        );
        $luminance = array_sum(array_map(
            fn (float $channel, int $index) => ($channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2)
                * [0.2126, 0.7152, 0.0722][$index],
            $channels,
            array_keys($channels),
        ));

        return $luminance > 0.179 ? '#000000' : '#ffffff';
    }
}
