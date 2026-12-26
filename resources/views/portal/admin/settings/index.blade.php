@extends('portal.layouts.app')

@section('title', 'Portaalinstellingen')
@section('header', 'Portaalinstellingen')
@section('lead', "De website, onderdelen en betalingen van je portaal.")

@php
    $tabs = [
        'website' => 'Website',
        'afbeeldingen' => 'Afbeeldingen',
        'regels' => 'Spelregels',
        'livechat' => 'Livechat',
        'functies' => 'Functies',
        'betalingen' => 'Betalingen',
        'systeem' => 'Systeem',
    ];
    // After a rejected form, open the tab with the error; otherwise the browser remembers the last tab.
    $errorTab = $errors->isEmpty() ? null : match (true) {
        $errors->hasAny(['hero_image', 'unique_image', 'steps_image']) => 'afbeeldingen',
        $errors->hasAny(['name', 'title', 'body']) => 'regels',
        $errors->has('webhook_url') => 'livechat',
        $errors->has('max_image_size_mb') => 'functies',
        $errors->has('payout_bank_account_uuid') => 'betalingen',
        default => 'website',
    };
    $payoutAccounts = collect(auth()->user()->bank_accounts)->where('type', '!==', 'PRIVATE');
@endphp

@section('content')
    <div class="portal-settings" x-data="{
        tabs: @js(array_keys($tabs)),
        tab: @js($errorTab) ?? sessionStorage.settingsTab,
        init() {
            if (! this.tabs.includes(this.tab)) this.tab = this.tabs[0];
            this.$watch('tab', value => sessionStorage.settingsTab = value);
        },
        move(step) {
            this.tab = this.tabs[(this.tabs.indexOf(this.tab) + step + this.tabs.length) % this.tabs.length];
            this.$nextTick(() => document.getElementById('tab-' + this.tab).focus());
        },
    }">
        <div class="portal-tabs" role="tablist" aria-label="Instellingen"
             @keydown.arrow-right.prevent="move(1)" @keydown.arrow-left.prevent="move(-1)">
            @foreach ($tabs as $key => $label)
                <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}"
                        :aria-selected="tab === '{{ $key }}'" :tabindex="tab === '{{ $key }}' ? 0 : -1"
                        @click="tab = '{{ $key }}'">{{ $label }}</button>
            @endforeach
        </div>

        <div x-show="tab === 'website'" x-cloak role="tabpanel" id="panel-website" aria-labelledby="tab-website" class="space-y-6">
            <section class="portal-card overflow-hidden">
                <div class="portal-card-head">
                    <div class="flex items-start gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
                            <x-heroicon-o-globe-americas class="h-5 w-5"/>
                        </span>
                        <div>
                            <h2 class="portal-card-title">Openbare website</h2>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Beheer teksten, kleuren, knoppen, social links, afbeeldingen en spelregels van Vunex.</p>
                        </div>
                    </div>
                </div>
                <form action="{{ route('portal.admin.settings.update-site-content') }}" method="POST" class="space-y-5 p-4 sm:p-6">
                    @csrf
                    @method('PUT')
                    @foreach([
                        'hero_title' => ['Hoofdtitel', 'Bijvoorbeeld: Jouw verhaal begint hier.'],
                        'hero_text' => ['Introductie', 'Korte tekst die bezoekers als eerste lezen.'],
                        'about_title' => ['Titel over ons', 'De titel boven de informatie over de stad.'],
                        'about_text' => ['Informatie over de stad', 'Vertel bezoekers wat jouw roleplayserver bijzonder maakt.'],
                    ] as $field => [$label, $hint])
                        <div>
                            <label for="{{ $field }}" class="block text-sm font-medium text-gray-900 dark:text-white">{{ $label }}</label>
                            @if(in_array($field, ['hero_title', 'about_title'], true))
                                <input id="{{ $field }}" name="{{ $field }}" type="text" maxlength="120" required
                                       value="{{ old($field, $siteContent->{$field}) }}"
                                       class="mt-1.5 block w-full rounded-md border-0 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-indigo-600 dark:bg-gray-700 dark:text-white dark:ring-gray-600 dark:focus:ring-indigo-500">
                            @else
                                <textarea id="{{ $field }}" name="{{ $field }}" rows="4" required
                                          class="mt-1.5 block w-full rounded-md border-0 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-indigo-600 dark:bg-gray-700 dark:text-white dark:ring-gray-600 dark:focus:ring-indigo-500">{{ old($field, $siteContent->{$field}) }}</textarea>
                            @endif
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</p>
                            @error($field)<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                    <div class="grid gap-4 border-t border-gray-200 pt-5 dark:border-gray-700 sm:grid-cols-2">
                        <div>
                            <label for="site_primary_color" class="block text-sm font-medium text-gray-900 dark:text-white">Hoofdkleur</label>
                            <input id="site_primary_color" name="site_primary_color" type="color" required value="{{ old('site_primary_color', $siteContent->site_primary_color) }}" class="mt-1.5 h-11 w-full rounded-md border border-gray-300 bg-white p-1 dark:border-gray-600 dark:bg-gray-700">
                            @error('site_primary_color')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="site_accent_color" class="block text-sm font-medium text-gray-900 dark:text-white">Accentkleur</label>
                            <input id="site_accent_color" name="site_accent_color" type="color" required value="{{ old('site_accent_color', $siteContent->site_accent_color) }}" class="mt-1.5 h-11 w-full rounded-md border border-gray-300 bg-white p-1 dark:border-gray-600 dark:bg-gray-700">
                            @error('site_accent_color')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        @if (\App\Models\BrandingSetting::current()->isNeutral())
                            <p class="portal-note sm:col-span-2">Het neutrale thema staat aan. Deze kleuren zie je pas weer als je bij Uiterlijk &amp; logo het Vunex-thema kiest.</p>
                        @endif
                    </div>
                    <div class="grid gap-4 border-t border-gray-200 pt-5 dark:border-gray-700 sm:grid-cols-2">
                        @foreach([
                            'primary_cta_label' => ['Primaire knoptekst', 'Bijvoorbeeld: Word onderdeel van de stad'],
                            'primary_cta_url' => ['Link van de primaire knop', 'HTTPS-link of intern pad, bijvoorbeeld /register'],
                            'secondary_cta_label' => ['Tweede knoptekst', 'Bijvoorbeeld: Bekijk onze Discord'],
                            'secondary_cta_url' => ['Link van de tweede knop', 'HTTPS-link of intern pad'],
                            'discord_url' => ['Discord-link', 'Bijvoorbeeld https://discord.vunex.nl'],
                            'instagram_url' => ['Instagram-link', 'Optioneel, gebruik een HTTPS-link'],
                            'youtube_url' => ['YouTube-link', 'Optioneel, gebruik een HTTPS-link'],
                        ] as $field => [$label, $hint])
                            <div>
                                <label for="{{ $field }}" class="block text-sm font-medium text-gray-900 dark:text-white">{{ $label }}</label>
                                <input id="{{ $field }}" name="{{ $field }}" type="text" value="{{ old($field, $siteContent->{$field}) }}" placeholder="{{ $hint }}" class="mt-1.5 block w-full rounded-md border-0 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-indigo-600 dark:bg-gray-700 dark:text-white dark:ring-gray-600">
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</p>
                                @error($field)<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                    <div class="flex justify-end border-t border-gray-200 pt-4 dark:border-gray-700">
                        <button type="submit" class="portal-button">
                            <x-heroicon-s-check class="h-4 w-4"/>
                            Website opslaan
                        </button>
                    </div>
                </form>
            </section>
        </div>

        <div x-show="tab === 'afbeeldingen'" x-cloak role="tabpanel" id="panel-afbeeldingen" aria-labelledby="tab-afbeeldingen" class="space-y-6">
            <section class="portal-card overflow-hidden">
                <div class="portal-card-head">
                    <h2 class="portal-card-title">Afbeeldingen openbare website</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Pas alle afbeeldingen van de openbare website aan. JPG, PNG of WebP tot 10 MB.</p>
                </div>
                <form action="{{ route('portal.admin.settings.update-site-images') }}" method="POST" enctype="multipart/form-data" class="grid gap-6 p-4 sm:grid-cols-2 sm:p-6 lg:grid-cols-4">
                    @csrf
                    @foreach([
                        'hero_image' => ['Hoofdfoto', 'hero_image_path'],
                        'unique_image' => ['Vunex uniek-foto', 'unique_image_path'],
                        'steps_image' => ['Avontuur-foto', 'steps_image_path'],
                    ] as $field => [$label, $column])
                        <div class="space-y-3">
                            <label for="{{ $field }}" class="block text-sm font-medium text-gray-900 dark:text-white">{{ $label }}</label>
                            @if($siteContent->{$column})
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($siteContent->{$column}) }}" alt="Huidige {{ strtolower($label) }}" class="h-36 w-full rounded-lg object-cover">
                            @else
                                <div class="grid h-36 place-items-center rounded-lg border border-dashed border-gray-300 text-sm text-gray-500 dark:border-gray-600 dark:text-gray-400">Nog geen foto ingesteld</div>
                            @endif
                            <input id="{{ $field }}" name="{{ $field }}" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 dark:text-gray-300 dark:file:bg-indigo-500/10 dark:file:text-indigo-300">
                            @if($siteContent->{$column})
                                <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                                    <input type="checkbox" name="remove_{{ $field }}" value="1" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-600">
                                    Verwijder deze foto
                                </label>
                            @endif
                            @error($field)<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                    <div class="flex justify-end border-t border-gray-200 pt-4 dark:border-gray-700 sm:col-span-2 lg:col-span-4">
                        <button type="submit" class="portal-button">
                            <x-heroicon-s-check class="h-4 w-4"/> Afbeeldingen opslaan
                        </button>
                    </div>
                </form>
            </section>
        </div>

        <div x-show="tab === 'regels'" x-cloak role="tabpanel" id="panel-regels" aria-labelledby="tab-regels" class="space-y-6">
            <section class="portal-card p-4 sm:p-5">
                <h2 class="portal-card-title">Categorie toevoegen</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Nieuwe categorieën blijven direct zichtbaar, ook als het regelbeheer is ingeklapt.</p>
                <form action="{{ route('portal.admin.settings.site-rules.categories.store') }}" method="POST" class="mt-4 flex flex-col gap-3 sm:flex-row">
                    @csrf
                    <label for="site-rule-category-name" class="sr-only">Nieuwe categorie</label>
                    <input id="site-rule-category-name" name="name" required maxlength="100" placeholder="Nieuwe categorie, bijvoorbeeld Roleplay" class="min-w-0 flex-1 rounded-md border-0 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 dark:bg-gray-700 dark:text-white dark:ring-gray-600">
                    <button type="submit" class="portal-button">Categorie toevoegen</button>
                    @error('name')<p role="alert" class="text-sm text-red-600">{{ $message }}</p>@enderror
                </form>
            </section>

            <details class="portal-card overflow-hidden" @if($errors->has('title') || $errors->has('body')) open @endif>
                <summary class="portal-card-head cursor-pointer list-none marker:content-none">
                    <span class="flex items-center justify-between gap-3">
                        <span>
                            <span class="block text-base font-semibold text-gray-900 dark:text-white">Spelregels beheren</span>
                            <span class="mt-1 block text-sm text-gray-500 dark:text-gray-400">Maak categorieën aan en voeg per categorie regels toe. Bezoekers vinden ze op de aparte pagina Regels.</span>
                        </span>
                        <x-heroicon-o-chevron-down class="h-4 w-4 shrink-0 text-gray-500"/>
                    </span>
                </summary>
                <div class="space-y-4 p-4 sm:p-5">
                    @if($errors->has('title') || $errors->has('body'))
                        <div role="alert" class="rounded-md bg-red-50 p-3 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300">
                            Controleer de titel en uitleg van de regel. De titel mag maximaal 160 tekens zijn en de uitleg maximaal 5000.
                        </div>
                    @endif
                    @forelse($siteRuleCategories as $category)
                        <details class="rounded-lg border border-gray-200 dark:border-gray-700" @if($errors->has('title') || $errors->has('body')) open @endif>
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 marker:content-none">
                                <span class="min-w-0">
                                    <span class="block truncate font-semibold text-gray-900 dark:text-white">{{ $category->name }}</span>
                                    <span class="mt-1 block text-xs text-gray-500 dark:text-gray-400">{{ $category->rules->count() }} regels</span>
                                </span>
                                <x-heroicon-o-chevron-down class="h-4 w-4 shrink-0 text-gray-500"/>
                            </summary>
                            <div class="space-y-3 border-t border-gray-200 p-3 dark:border-gray-700 sm:p-4">
                                <form action="{{ route('portal.admin.settings.site-rules.categories.destroy', $category) }}" method="POST" onsubmit="return confirm('Verwijder deze categorie en alle regels erin?')" class="flex justify-end">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-red-600 hover:text-red-500">Categorie verwijderen</button>
                                </form>
                                @forelse($category->rules as $siteRule)
                                    <details class="rounded-md bg-gray-50 dark:bg-gray-700/50">
                                        <summary class="cursor-pointer list-none px-3 py-2.5 text-sm font-medium text-gray-800 marker:content-none dark:text-gray-100">{{ $siteRule->title }}</summary>
                                        <form action="{{ route('portal.admin.settings.site-rules.update', $siteRule) }}" method="POST" class="grid gap-2 border-t border-gray-200 p-3 dark:border-gray-600">
                                            @csrf
                                            @method('PUT')
                                            <input name="title" required maxlength="160" value="{{ $siteRule->title }}" aria-label="Titel van de regel" class="rounded-md border-0 bg-white px-3 py-1.5 text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 dark:bg-gray-700 dark:text-white dark:ring-gray-600">
                                            <textarea name="body" required maxlength="5000" rows="2" aria-label="Uitleg van de regel" class="rounded-md border-0 bg-white px-3 py-1.5 text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 dark:bg-gray-700 dark:text-white dark:ring-gray-600">{{ $siteRule->body }}</textarea>
                                            <div class="flex flex-wrap justify-between gap-2">
                                                <button type="submit" class="text-xs font-semibold text-indigo-600 hover:text-indigo-500">Opslaan</button>
                                                <button form="delete-site-rule-{{ $siteRule->id }}" type="submit" class="text-xs font-medium text-red-600 hover:text-red-500">Verwijderen</button>
                                            </div>
                                        </form>
                                        <form id="delete-site-rule-{{ $siteRule->id }}" action="{{ route('portal.admin.settings.site-rules.destroy', $siteRule) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                    </details>
                                @empty
                                    <p class="text-sm text-gray-500 dark:text-gray-400">Nog geen regels in deze categorie.</p>
                                @endforelse
                                <form action="{{ route('portal.admin.settings.site-rules.store', $category) }}" method="POST" class="grid gap-3 border-t border-gray-200 pt-4 dark:border-gray-700">
                                    @csrf
                                    <input name="title" required maxlength="160" placeholder="Titel van de regel" class="rounded-md border-0 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 dark:bg-gray-700 dark:text-white dark:ring-gray-600">
                                    <textarea name="body" required maxlength="5000" rows="2" placeholder="Leg de regel duidelijk uit" class="rounded-md border-0 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 dark:bg-gray-700 dark:text-white dark:ring-gray-600"></textarea>
                                    <button type="submit" class="justify-self-start rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700 dark:bg-gray-600 dark:hover:bg-gray-500">Regel toevoegen</button>
                                </form>
                            </div>
                        </details>
                    @empty
                        <p class="rounded-lg bg-gray-50 p-4 text-sm text-gray-600 dark:bg-gray-700/50 dark:text-gray-300">Er zijn nog geen categorieën. Voeg hierboven je eerste categorie toe.</p>
                    @endforelse
                </div>
            </details>
        </div>

        <div x-show="tab === 'livechat'" x-cloak role="tabpanel" id="panel-livechat" aria-labelledby="tab-livechat" class="space-y-6">
            <section class="portal-card overflow-hidden">
                <div class="portal-card-head">
                    <h2 class="portal-card-title">Melding bij nieuwe livechat</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Discord ontvangt een embed met de bezoekersnaam, Minecraft-naam en het eerste bericht.</p>
                </div>
                <form action="{{ route('portal.admin.settings.update-site-chat') }}" method="POST" class="space-y-4 p-4 sm:p-6">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="webhook_url" class="block text-sm font-medium text-gray-900 dark:text-white">Discord-webhook URL</label>
                        <input id="webhook_url" name="webhook_url" type="password" autocomplete="new-password" placeholder="{{ $siteChatSettings->webhook_url ? 'Er is een webhook ingesteld. Laat leeg om deze te behouden.' : 'https://discord.com/api/webhooks/…' }}" class="mt-1.5 block w-full rounded-md border-0 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-indigo-600 dark:bg-gray-700 dark:text-white dark:ring-gray-600">
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">De URL wordt versleuteld opgeslagen en nooit opnieuw in het formulier getoond.</p>
                        @error('webhook_url')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                    </div>
                    @if($siteChatSettings->webhook_url)
                        <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                            <input type="checkbox" name="remove_webhook_url" value="1" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-600">
                            Verwijder de ingestelde webhook
                        </label>
                    @endif
                    <div class="flex justify-end border-t border-gray-200 pt-4 dark:border-gray-700">
                        <button type="submit" class="portal-button">
                            <x-heroicon-s-check class="h-4 w-4"/> Livechat-instellingen opslaan
                        </button>
                    </div>
                </form>
            </section>
        </div>

        <div x-show="tab === 'functies'" x-cloak role="tabpanel" id="panel-functies" aria-labelledby="tab-functies" class="space-y-6">
            <div class="portal-card">
                <div class="portal-card-head">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="portal-card-title">Functies</h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Wat uitstaat is voor niemand zichtbaar, ook niet voor beheerders. Wie wat mag binnen een feature stel je in bij Rollen.</p>
                        </div>
                    </div>
                </div>
                <form action="{{ route('portal.admin.settings.update-features') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="portal-card-body space-y-4">
                        @foreach($features as $feature)
                            <div class="relative flex items-start py-2">
                                <div class="flex h-6 items-center">
                                    <input type="checkbox"
                                           name="features[{{ $feature->key }}]"
                                           id="feature_{{ $feature->key }}"
                                           @checked($feature->is_enabled)
                                           class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600 dark:border-gray-600 dark:bg-gray-700 dark:ring-offset-gray-800">
                                </div>
                                <div class="ml-3">
                                    <label for="feature_{{ $feature->key }}" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ $feature->name }}
                                    </label>
                                    @if($feature->description)
                                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $feature->description }}</p>
                                    @endif
                                    @if($requires = \App\Support\Features::requires($feature->key))
                                        <p class="text-xs text-gray-500 dark:text-gray-400">Werkt alleen als {{ \App\Support\Features::name($requires) }} aanstaat.</p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="px-4 py-3 bg-gray-50 dark:bg-gray-800/50 text-right sm:px-6 border-t border-gray-200 dark:border-gray-700">
                        <button type="submit" class="portal-button">
                            <x-heroicon-s-check class="h-4 w-4" />
                            Opslaan
                        </button>
                    </div>
                </form>
            </div>

            <div class="portal-card">
                <div class="portal-card-head">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="portal-card-title">Plotafbeeldingen</h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Stel in hoe groot een foto mag zijn bij het plaatsen van een plot te koop of te huur.</p>
                        </div>
                    </div>
                </div>
                <form action="{{ route('portal.admin.settings.update-plot-listing-settings') }}" method="POST" class="portal-card-body">
                    @csrf
                    @method('PUT')

                    <div class="space-y-4">
                        <div>
                            <label for="max_image_size_mb" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Maximale afbeeldingsgrootte (MB)
                            </label>
                            <div class="mt-1">
                                <input type="number"
                                       name="max_image_size_mb"
                                       id="max_image_size_mb"
                                       min="1"
                                       max="200"
                                       step="1"
                                       value="{{ old('max_image_size_mb', $plotListingSettings->max_image_size_mb ?? \App\Models\PlotListingSetting::DEFAULT_MAX_IMAGE_SIZE_MB) }}"
                                       class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
                            </div>
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                Deze instelling geldt voor foto’s bij plotverkoop en plotverhuur. Voor grote afbeeldingen kun je hier meer MB instellen.
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <button type="submit"
                                class="portal-button">
                            <x-heroicon-s-check class="h-4 w-4"/>
                            Opslaan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div x-show="tab === 'betalingen'" x-cloak role="tabpanel" id="panel-betalingen" aria-labelledby="tab-betalingen" class="space-y-6">
            @foreach ([
                'permits' => ['Vergunningen', 'vergunningsgelden', 'update-permit-settings', $permitSettings],
                'companies' => ['Bedrijven', 'kosten van bedrijfsaanvragen', 'update-company-settings', $companySettings],
            ] as $feature => [$label, $money, $action, $settings])
                @feature($feature)
                    <section class="portal-card">
                        <div class="portal-card-head">
                            <h2 class="portal-card-title">{{ $label }}</h2>
                            <p class="portal-note">Op deze rekening komen de {{ $money }} binnen. Terugbetalingen gaan er ook vanaf.</p>
                        </div>
                        <form action="{{ route('portal.admin.settings.'.$action) }}" method="POST" class="portal-card-body">
                            @csrf
                            @method('PUT')
                            <label for="payout_{{ $feature }}" class="block text-sm font-medium">Uitbetalingsrekening</label>
                            <select name="payout_bank_account_uuid" id="payout_{{ $feature }}" class="mt-1.5 block w-full rounded-md border px-3 py-2.5 text-sm">
                                <option value="">Selecteer een bankrekening</option>
                                @foreach ($payoutAccounts as $account)
                                    <option value="{{ $account['uuid'] }}" @selected($settings->payout_bank_account_uuid === $account['uuid'])>
                                        {{ $account['name'] }} (€ {{ number_format($account['balance'], 2, ',', '.') }})
                                    </option>
                                @endforeach
                            </select>
                            @error('payout_bank_account_uuid')<p class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                            <p class="portal-note">Je ziet hier de rekeningen waar jij bij kunt, behalve privérekeningen. Met OP-rechten op de server zijn dat ook alle overheidsrekeningen.</p>
                            <div class="mt-6 flex justify-end">
                                <button type="submit" class="portal-button"><x-heroicon-s-check class="h-4 w-4"/> Opslaan</button>
                            </div>
                        </form>
                    </section>
                @endfeature
            @endforeach
        </div>

        <div x-show="tab === 'systeem'" x-cloak role="tabpanel" id="panel-systeem" aria-labelledby="tab-systeem" class="space-y-6">
            <section class="portal-card">
                <div class="portal-card-head">
                    <h2 class="portal-card-title">Verbinding met de Minecraft-server</h2>
                    <p class="portal-note">Test of het portaal de OpenMinetopia-plugin bereikt en of de api-key klopt.</p>
                </div>
                <form action="{{ route('portal.admin.settings.plugin-check') }}" method="POST" class="portal-card-body">
                    @csrf
                    <button type="submit" class="portal-button"><x-heroicon-o-signal class="h-4 w-4"/> Verbinding testen</button>
                </form>
            </section>

            <div class="portal-card">
                <div class="portal-card-head">
                    <h3 class="portal-card-title">Systeeminformatie</h3>
                </div>
                <div class="portal-card-body">
                    <dl class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">PHP-versie</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-white">{{ phpversion() }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Laravel-versie</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-white">{{ app()->version() }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Omgeving</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-white">{{ ucfirst(config('app.env')) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Debugmodus</dt>
                            <dd class="mt-1">
                                <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium {{ config('app.debug')
                                    ? 'bg-yellow-50 text-yellow-700 ring-1 ring-inset ring-yellow-600/20 dark:bg-yellow-500/10 dark:text-yellow-400 dark:ring-yellow-500/20'
                                    : 'bg-green-50 text-green-700 ring-1 ring-inset ring-green-600/20 dark:bg-green-500/10 dark:text-green-400 dark:ring-green-500/20'
                                }}">
                                    {{ config('app.debug') ? 'Ingeschakeld' : 'Uitgeschakeld' }}
                                </span>
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
