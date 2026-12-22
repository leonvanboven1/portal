{{-- Covers the page until a valid key is entered. There is no way to close it: the server sends it with every page. --}}
<div id="activation" class="site-activation" role="dialog" aria-modal="true" aria-labelledby="activation-title">
    <div class="site-auth-card">
        <span class="site-auth-card-mark"><x-heroicon-o-key class="h-5 w-5"/></span>
        <h2 id="activation-title">Activeer je portaal</h2>
        <p>Vul de key in die je bij je portaal hebt gekregen. Dit hoeft maar één keer.</p>
        <form method="POST" action="{{ route('activation.store') }}">
            @csrf
            <x-portal.input name="key" label="Key" placeholder="VUNEX-XXXXX-XXXXX-XXXXX" autocomplete="off" spellcheck="false" autofocus required />
            <button type="submit" class="site-button">Activeren</button>
        </form>
    </div>
</div>
<script>
    for (const element of document.body.children) {
        if (element.id !== 'activation') element.inert = true;
    }
    document.documentElement.style.overflow = 'hidden';
    document.getElementById('key').focus();
</script>
