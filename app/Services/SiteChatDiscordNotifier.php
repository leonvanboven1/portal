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
    public function sendNewConversation(SiteChatConversation $conversation, string $chatUrl): void
    {
        $visitor = $conversation->visitor;
        $minecraftName = $visitor?->minecraft_username ?: $conversation->visitor_name;
        $message = $conversation->messages()->oldest('id')->first();

        $this->send($conversation, [
            'title' => 'Nieuwe livechat',
            'description' => 'Er is een nieuw gesprek gestart op de Vunex-website.',
            'color' => 0x315847,
            'fields' => [
                ['name' => 'Minecraft-gebruiker', 'value' => Str::limit($minecraftName, 100), 'inline' => true],
                ['name' => 'Bezoeker', 'value' => Str::limit($conversation->visitor_name, 100), 'inline' => true],
                ['name' => 'Eerste bericht', 'value' => Str::limit($message?->body ?: 'Geen bericht', 1000), 'inline' => false],
                ['name' => 'Open gesprek', 'value' => "[Open chat in het portaal]({$chatUrl})", 'inline' => false],
            ],
            'timestamp' => $conversation->created_at->toIso8601String(),
            'footer' => ['text' => 'Vunex Livechat'],
        ]);
    }

    public function sendConversationClosed(SiteChatConversation $conversation, string $closedBy, string $chatUrl): void
    {
        $this->send($conversation, [
            'title' => 'Livechat gesloten',
            'description' => 'Een livechatgesprek is afgesloten.',
            'color' => 0x69756E,
            'fields' => [
                ['name' => 'Bezoeker', 'value' => Str::limit($conversation->visitor_name, 100), 'inline' => true],
                ['name' => 'Gesloten door', 'value' => Str::limit($closedBy, 100), 'inline' => true],
                ['name' => 'Gesprek', 'value' => "[Open chat in het portaal]({$chatUrl})", 'inline' => false],
            ],
            'timestamp' => now()->toIso8601String(),
            'footer' => ['text' => 'Vunex Livechat'],
        ]);
    }

    private function send(SiteChatConversation $conversation, array $embed): void
    {
        $webhookUrl = SiteChatSetting::current()->webhook_url;
        if (! $webhookUrl) {
            return;
        }

        try {
            $response = Http::acceptJson()
                ->connectTimeout(1)
                ->timeout(3)
                ->withoutRedirecting()
                ->post($webhookUrl, [
                    'allowed_mentions' => ['parse' => []],
                    'embeds' => [$embed],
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
