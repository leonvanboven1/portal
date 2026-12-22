<?php

namespace App\Http\Controllers\Admin;

use App\Console\Commands\PortalCheck;
use App\Http\Controllers\Controller;
use App\Models\PortalFeature;
use App\Models\PermitSetting;
use App\Models\CompanySetting;
use App\Models\PlotListingSetting;
use App\Models\SiteContent;
use App\Models\SiteChatSetting;
use App\Models\SiteRule;
use App\Models\SiteRuleCategory;
use App\Services\Plugin\PluginConnectionCheck;
use App\Support\Features;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SettingsController extends Controller
{
    public function index()
    {
        return view('portal.admin.settings.index', [
            'features' => PortalFeature::whereIn('key', array_keys(Features::ALL))->get()
                ->sortBy(fn (PortalFeature $feature) => array_search($feature->key, array_keys(Features::ALL))),
            'permitSettings' => PermitSetting::first() ?? PermitSetting::create([]),
            'companySettings' => CompanySetting::first() ?? CompanySetting::create([]),
            'plotListingSettings' => PlotListingSetting::first() ?? PlotListingSetting::create([
                'max_image_size_mb' => PlotListingSetting::DEFAULT_MAX_IMAGE_SIZE_MB,
            ]),
            'siteContent' => SiteContent::current(),
            'siteChatSettings' => SiteChatSetting::current(),
            'siteRuleCategories' => SiteRuleCategory::with('rules')->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function checkPlugin(PluginConnectionCheck $check)
    {
        $url = (string) config('plugin.api.url');
        $key = (string) config('plugin.api.key');

        if ($url === '' || $key === '') {
            return back()->with('error', 'Er is nog geen adres of api-key van de plugin ingesteld.');
        }

        $result = $check->check($url, $key);

        return back()->with($result['reachable'] && $result['auth_ok'] ? 'success' : 'error', PortalCheck::message($url, $result));
    }

    public function updateSiteContent(Request $request)
    {
        $validated = $request->validate([
            'hero_title' => ['required', 'string', 'max:120'],
            'hero_text' => ['required', 'string', 'max:2000'],
            'about_title' => ['required', 'string', 'max:120'],
            'about_text' => ['required', 'string', 'max:5000'],
            'site_primary_color' => ['bail', 'sometimes', 'required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'site_accent_color' => ['bail', 'sometimes', 'required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'primary_cta_label' => ['bail', 'nullable', 'string', 'max:80', 'required_with:primary_cta_url'],
            'primary_cta_url' => ['bail', 'nullable', 'string', 'max:2048', 'required_with:primary_cta_label', function (string $attribute, mixed $value, \Closure $fail) {
                if (filled($value) && ! $this->isSafeSiteLink($value)) {
                    $fail('Gebruik een HTTPS-link of een intern pad dat met één slash begint.');
                }
            }],
            'secondary_cta_label' => ['bail', 'nullable', 'string', 'max:80', 'required_with:secondary_cta_url'],
            'secondary_cta_url' => ['bail', 'nullable', 'string', 'max:2048', 'required_with:secondary_cta_label', function (string $attribute, mixed $value, \Closure $fail) {
                if (filled($value) && ! $this->isSafeSiteLink($value)) {
                    $fail('Gebruik een HTTPS-link of een intern pad dat met één slash begint.');
                }
            }],
            'discord_url' => ['bail', 'nullable', 'url', 'max:255', function (string $attribute, mixed $value, \Closure $fail) {
                if (filled($value) && strtolower((string) parse_url($value, PHP_URL_SCHEME)) !== 'https') {
                    $fail('Sociale links moeten HTTPS gebruiken.');
                }
            }],
            'instagram_url' => ['bail', 'nullable', 'url', 'max:255', function (string $attribute, mixed $value, \Closure $fail) {
                if (filled($value) && strtolower((string) parse_url($value, PHP_URL_SCHEME)) !== 'https') {
                    $fail('Sociale links moeten HTTPS gebruiken.');
                }
            }],
            'youtube_url' => ['bail', 'nullable', 'url', 'max:255', function (string $attribute, mixed $value, \Closure $fail) {
                if (filled($value) && strtolower((string) parse_url($value, PHP_URL_SCHEME)) !== 'https') {
                    $fail('Sociale links moeten HTTPS gebruiken.');
                }
            }],
        ]);

        SiteContent::current()->update($validated);

        return back()->with('success', 'De inhoud van de website is bijgewerkt.');
    }

    private function isSafeSiteLink(string $url): bool
    {
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return ! str_contains($url, '\\') && ! preg_match('/[\x00-\x20]/', $url);
        }

        return strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https'
            && filled(parse_url($url, PHP_URL_HOST));
    }

    public function updateSiteChatSettings(Request $request)
    {
        $validated = $request->validate([
            'webhook_url' => [
                'bail',
                'nullable',
                'string',
                'max:255',
                'url',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (! filled($value)) {
                        return;
                    }

                    $parts = parse_url($value);
                    $host = strtolower($parts['host'] ?? '');
                    $path = $parts['path'] ?? '';

                    if (strtolower($parts['scheme'] ?? '') !== 'https'
                        || ! in_array($host, ['discord.com', 'discordapp.com'], true)
                        || isset($parts['user'])
                        || isset($parts['pass'])
                        || (isset($parts['port']) && $parts['port'] !== 443)
                        || ! str_starts_with($path, '/api/webhooks/')) {
                        $fail('Gebruik een HTTPS Discord-webhook URL van discord.com of discordapp.com.');
                    }
                },
            ],
            'remove_webhook_url' => ['nullable', 'boolean'],
        ]);

        $settings = SiteChatSetting::current();
        if ($request->boolean('remove_webhook_url')) {
            $settings->webhook_url = null;
        } elseif (filled($validated['webhook_url'] ?? null)) {
            $settings->webhook_url = $validated['webhook_url'];
        }
        $settings->save();

        return back()->with('success', 'De livechat-instellingen zijn bijgewerkt.');
    }

    public function updateSiteImages(Request $request)
    {
        $request->validate([
            'hero_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'unique_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'steps_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'remove_hero_image' => ['nullable', 'boolean'],
            'remove_unique_image' => ['nullable', 'boolean'],
            'remove_steps_image' => ['nullable', 'boolean'],
        ]);

        $content = SiteContent::current();
        $replacedPaths = [];

        foreach ([
            'hero_image' => 'hero_image_path',
            'unique_image' => 'unique_image_path',
            'steps_image' => 'steps_image_path',
        ] as $input => $column) {
            $remove = $request->boolean('remove_'.$input);
            if (! $request->hasFile($input) && ! $remove) {
                continue;
            }

            $replacedPaths[] = $content->{$column};
            $content->{$column} = null;

            if ($request->hasFile($input)) {
                $path = $request->file($input)->store('site', 'public');
                if (! $path) {
                    throw new RuntimeException("Het opslaan van de afbeelding {$input} is mislukt.");
                }
                $content->{$column} = $path;
            }
        }

        $content->save();

        foreach (array_filter($replacedPaths) as $path) {
            if (! Storage::disk('public')->delete($path) && Storage::disk('public')->exists($path)) {
                throw new RuntimeException("Het verwijderen van de oude website-afbeelding {$path} is mislukt.");
            }
        }

        return back()->with('success', 'De afbeeldingen van de website zijn bijgewerkt.');
    }

    public function storeSiteRuleCategory(Request $request)
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $validated['sort_order'] = (int) SiteRuleCategory::max('sort_order') + 1;
        SiteRuleCategory::create($validated);

        return back()->with('success', 'De regelcategorie is toegevoegd.');
    }

    public function destroySiteRuleCategory(SiteRuleCategory $category)
    {
        $category->delete();

        return back()->with('success', 'De regelcategorie en bijbehorende regels zijn verwijderd.');
    }

    public function storeSiteRule(Request $request, SiteRuleCategory $category)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:5000'],
        ]);
        $validated['sort_order'] = (int) $category->rules()->max('sort_order') + 1;
        $category->rules()->create($validated);

        return back()->with('success', 'De regel is toegevoegd.');
    }

    public function updateSiteRule(Request $request, SiteRule $siteRule)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:5000'],
        ]);
        $siteRule->update($validated);

        return back()->with('success', 'De regel is bijgewerkt.');
    }

    public function destroySiteRule(SiteRule $siteRule)
    {
        $siteRule->delete();

        return back()->with('success', 'De regel is verwijderd.');
    }

    public function updateFeatures(Request $request)
    {
        $features = PortalFeature::whereIn('key', array_keys(Features::ALL))->get();

        foreach ($features as $feature) {
            $feature->update([
                'is_enabled' => $request->has("features.{$feature->key}")
            ]);
        }

        return redirect()->route('portal.admin.settings.index')
            ->with('success', 'Portal functies zijn succesvol bijgewerkt.');
    }

    public function updatePermitSettings(Request $request)
    {
        $validated = $request->validate([
            'payout_bank_account_uuid' => 'required|string'
        ], [
            'payout_bank_account_uuid.required' => 'Selecteer een bankrekening voor vergunningsbetalingen.'
        ]);

        $settings = PermitSetting::first() ?? new PermitSetting();
        $settings->payout_bank_account_uuid = $validated['payout_bank_account_uuid'];
        $settings->save();

        return back()->with('success', 'Vergunningsinstellingen zijn succesvol bijgewerkt.');
    }

    public function updateCompanySettings(Request $request)
    {
        $validated = $request->validate([
            'payout_bank_account_uuid' => 'required|string'
        ], [
            'payout_bank_account_uuid.required' => 'Selecteer een bankrekening voor bedrijfsaanvragen.'
        ]);

        $settings = CompanySetting::first() ?? new CompanySetting();
        $settings->payout_bank_account_uuid = $validated['payout_bank_account_uuid'];
        $settings->save();

        return back()->with('success', 'Bedrijfsinstellingen zijn succesvol bijgewerkt.');
    }

    public function updatePlotListingSettings(Request $request)
    {
        $validated = $request->validate([
            'max_image_size_mb' => 'required|integer|min:1|max:200',
        ], [
            'max_image_size_mb.required' => 'Vul een maximale afbeeldingsgrootte in.',
            'max_image_size_mb.integer' => 'De maximale afbeeldingsgrootte moet een heel getal zijn.',
            'max_image_size_mb.min' => 'De maximale afbeeldingsgrootte moet minimaal 1 MB zijn.',
            'max_image_size_mb.max' => 'De maximale afbeeldingsgrootte mag niet groter dan 200 MB zijn.',
        ]);

        $settings = PlotListingSetting::first() ?? new PlotListingSetting();
        $settings->max_image_size_mb = $validated['max_image_size_mb'];
        $settings->save();

        return back()->with('success', 'De maximale afbeeldingsgrootte voor plots is succesvol bijgewerkt.');
    }
} 