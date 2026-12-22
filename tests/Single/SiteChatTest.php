<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\SiteChatConversation;
use App\Models\SiteChatMessage;
use App\Models\SiteChatSetting;
use App\Models\SiteChatStaffPresence;
use App\Models\User;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

function liveChatStaff(bool $withPermission = true): User
{
    $role = Role::create([
        'name' => 'Chatmedewerker '.Str::random(6),
        'slug' => 'chatmedewerker-'.Str::random(8),
    ]);

    if ($withPermission) {
        $role->permissions()->sync(Permission::where('slug', 'manage-live-chat')->pluck('id'));
    }

    $user = User::create([
        'name' => 'Chatmedewerker',
        'email' => Str::uuid().'@example.com',
        'minecraft_username' => 'Chat'.Str::random(8),
        'minecraft_uuid' => str_replace('-', '', (string) Str::uuid()),
        'minecraft_plain_uuid' => (string) Str::uuid(),
        'password' => Hash::make('geheim123'),
        'token' => Str::random(32),
        'minecraft_verified' => true,
    ]);
    $user->roles()->attach($role);

    return $user;
}

it('lets an anonymous visitor chat with available staff and see who replies', function () {
    $this->getJson('http://portaal.test/live-chat/status')
        ->assertOk()
        ->assertJsonPath('available', false);

    $this->postJson('http://portaal.test/live-chat', [
        'visitor_name' => 'Bezoeker',
        'body' => 'Ik heb een vraag.',
    ])->assertCreated()
        ->assertJsonPath('conversation.visitor_name', 'Bezoeker')
        ->assertJsonPath('messages.0.body', 'Ik heb een vraag.');

    $conversation = SiteChatConversation::firstOrFail();
    expect($conversation->messages)->toHaveCount(1)
        ->and($conversation->messages->first()->sender_type)->toBe('visitor');

    $staff = liveChatStaff();
    $this->actingAs($staff)
        ->postJson("http://portaal.test/portal/admin/live-chat/conversations/{$conversation->id}/messages", [
            'body' => 'Hoi Bezoeker, ik help je graag.',
        ])->assertCreated();

    $this->getJson('http://portaal.test/live-chat/status')
        ->assertOk()
        ->assertJsonPath('available', false)
        ->assertJsonPath('conversation.staff_name', $staff->minecraft_username)
        ->assertJsonPath('messages.1.sender_name', $staff->minecraft_username);
});

it('shows staff as available after their authenticated panel heartbeat', function () {
    $staff = liveChatStaff();

    $this->actingAs($staff)
        ->postJson('http://portaal.test/portal/admin/live-chat/presence')
        ->assertNoContent();

    expect(SiteChatStaffPresence::where('user_id', $staff->id)->exists())->toBeTrue();

    $this->getJson('http://portaal.test/live-chat/status')
        ->assertOk()
        ->assertJsonPath('available', true);

    $this->get('http://portaal.test/portal/admin/live-chat')
        ->assertOk()
        ->assertSee('Open gesprekken');
});

it('sends a Discord embed when a new livechat starts', function () {
    $webhookUrl = 'https://discord.com/api/webhooks/123456789/secret-token';
    Http::fake();
    SiteChatSetting::create(['webhook_url' => $webhookUrl]);

    $this->postJson('http://portaal.test/live-chat', [
        'visitor_name' => 'Bezoeker',
        'body' => 'Ik heb een vraag over mijn account.',
    ])->assertCreated();

    Http::assertSent(fn (ClientRequest $request) => $request->url() === $webhookUrl
        && $request['embeds'][0]['title'] === 'Nieuwe livechat'
        && $request['embeds'][0]['fields'][1]['value'] === 'Bezoeker'
        && $request['embeds'][0]['fields'][2]['value'] === 'Ik heb een vraag over mijn account.'
        && str_contains($request['embeds'][0]['fields'][3]['value'], '?conversation=')
        && $request['allowed_mentions']['parse'] === []);

    expect(SiteChatSetting::query()->toBase()->value('webhook_url'))->not->toBe($webhookUrl);
});

it('sends one Discord embed when staff closes a livechat', function () {
    $webhookUrl = 'https://discord.com/api/webhooks/123456789/secret-token';
    Http::fake();
    SiteChatSetting::create(['webhook_url' => $webhookUrl]);

    $this->postJson('http://portaal.test/live-chat', [
        'visitor_name' => 'Bezoeker',
        'body' => 'Ik heb een vraag.',
    ])->assertCreated();

    $conversation = SiteChatConversation::firstOrFail();
    $staff = liveChatStaff();
    $closeUrl = "http://portaal.test/portal/admin/live-chat/conversations/{$conversation->id}/close";

    $this->actingAs($staff)->postJson($closeUrl)->assertOk();
    $this->postJson($closeUrl)->assertOk();

    Http::assertSent(fn (ClientRequest $request) => $request->url() === $webhookUrl
        && $request['embeds'][0]['title'] === 'Livechat gesloten'
        && $request['embeds'][0]['fields'][0]['value'] === 'Bezoeker'
        && $request['embeds'][0]['fields'][1]['value'] === $staff->minecraft_username
        && str_contains($request['embeds'][0]['fields'][2]['value'], "?conversation={$conversation->id}"));
    Http::assertSentCount(2);
    expect($conversation->fresh()->status)->toBe('closed');
});

it('keeps chat administration behind its dedicated permission', function () {
    $staff = liveChatStaff(withPermission: false);

    $this->actingAs($staff)
        ->get('http://portaal.test/portal/admin/live-chat')
        ->assertForbidden();

    $this->actingAs($staff)
        ->postJson('http://portaal.test/portal/admin/live-chat/presence')
        ->assertForbidden();
});
