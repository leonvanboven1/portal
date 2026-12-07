<?php

namespace App\Services;

use App\Models\SiteChatConversation;
use App\Models\SiteChatSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SiteChatDiscordNotifier
{
    public function sendNewConversation(SiteChatConversation $conversation): void
    {
        $webhookUrl = SiteChatSetting::current()->webhook_url;
        if (! $webhookUrl) {
            return;
        }

        $visitor = $conversation->visitor;
        $minecraftName = $visitor?->minecraft_username ?: $conversation->visitor_name;
        $message = $conversation->messages()->oldest('id')->first();

        try {
            $response = Http::acceptJson()
                ->connectTimeout(1)
                ->timeout(3)
                ->withoutRedirecting()
                ->post($webhookUrl, [
                    'allowed_mentions' => ['parse' => []],
                    'embeds' => [[
                        'title' => 'Nieuwe livechat',
                        'description' => 'Er is een nieuw gesprek gestart op de Vunex-website.',
                        'color' => 0x315847,
                        'fields' => [
                            ['name' => 'Minecraft-gebruiker', 'value' => $minecraftName, 'inline' => true],
                            ['name' => 'Bezoeker', 'value' => $conversation->visitor_name, 'inline' => true],
                            ['name' => 'Eerste bericht', 'value' => Str::limit($message?->body ?: 'Geen bericht', 1000), 'inline' => false],
                        ],
                        'timestamp' => $conversation->created_at->toIso8601String(),
                        'footer' => ['text' => 'Vunex Livechat'],
                    ]],
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('Discord livechat webhook could not be reached.', [
                'conversation_id' => $conversation->id,
                'exception_class' => $exception::class,
            ]);

            return;
        }

        if (! $response->successful()) {
            Log::warning('Discord livechat webhook returned an unsuccessful response.', [
                'conversation_id' => $conversation->id,
                'status' => $response->status(),
            ]);
        }
    }
}
