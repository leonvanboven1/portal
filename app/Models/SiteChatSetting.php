<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteChatSetting extends Model
{
    protected $fillable = ['webhook_url'];

    protected $casts = ['webhook_url' => 'encrypted'];

    public static function current(): self
    {
        return self::query()->oldest('id')->first() ?? self::create();
    }
}
