{{-- Couleurs de l'entreprise, incluses dans la page Entreprise. --}}
<?php
$couleurs = [
    'couleur_principale' => [__('Main color'), __('Banner of the client area, buttons, links, active menu'), '#009aba'],
    'couleur_secondaire' => [__('Secondary color'), __('Buttons and links under the mouse, highlights'), '#007c96'],
    'couleur_menu'       => [__('Side menu'), __('Menu background for agents and administrators'), '#343a40'],
];
?>
<hr>
<h5>{{ __('Brand colors') }}</h5>
<p class="text-muted">{{ __('Leave a field empty to keep the original color. Alert, priority and message colors do not change.') }}</p>
<div class="row" id="charte-champs">
    @foreach($couleurs as $champ => [$titre, $aide, $origine])
    <div class="col-md-4">
        <div class="form-group {{ $errors->has($champ) ? 'has-error' : '' }}">
            <label for="{{ $champ }}">{{ $titre }}</label>
            <div class="input-group">
                <div class="input-group-prepend">
                    <input type="color" class="charte-palette" data-champ="{{ $champ }}" value="{{ $origine }}" aria-label="{{ $titre }}" style="width: 46px; height: 100%; padding: 2px; border: 1px solid #ced4da;">
                </div>
                <input type="text" class="form-control charte-code" id="{{ $champ }}" name="{{ $champ }}" maxlength="7" autocomplete="off" data-origine="{{ $origine }}" placeholder="{{ $origine }}" value="{{ old($champ, $companys->$champ) }}">
            </div>
            <small class="text-muted">{{ $aide }}</small>
            {!! $errors->first($champ, '<span class="help-block d-block">:message</span>') !!}
        </div>
    </div>
    @endforeach
</div>
<div id="charte-avis" class="mb-2" role="status"></div>

<label>{{ __('Preview') }}</label>
<div id="charte-apercu" style="display: flex; border: 1px solid #ced4da; border-radius: 4px; overflow: hidden; max-width: 720px;">
    <div data-zone="menu" style="width: 170px; padding: 12px;">
        <div style="padding: 6px 10px;">{{ __('Inbox') }}</div>
        <div data-zone="actif" style="padding: 6px 10px; border-radius: 4px;">{{ __('My tickets') }}</div>
        <div style="padding: 6px 10px;">{{ __('Unassigned') }}</div>
    </div>
    <div style="flex: 1; background: #fff;">
        <div data-zone="bandeau" style="padding: 12px 16px;">{{ __('Banner of the client area') }}</div>
        <div style="padding: 16px;">
            <span data-zone="bouton" style="display: inline-block; padding: 6px 14px; border-radius: 4px;">{{ __('Button') }}</span>
            <span data-zone="survol" style="display: inline-block; padding: 6px 14px; border-radius: 4px;">{{ __('Button under the mouse') }}</span>
            <span data-zone="lien" style="margin-left: 10px;">{{ __('A link') }}</span>
        </div>
    </div>
</div>
<button type="button" id="charte-origine" class="btn btn-default btn-sm mt-2">{{ __('Original colors') }}</button>
<small class="text-muted ml-2">{{ __('Nothing changes on the site until you save.') }}</small>

<script type="text/javascript">
$(function () {
    // Mêmes règles que app/Services/Charte.php.
    function rvb(c) { return [1, 3, 5].map(function (i) { return parseInt(c.substr(i, 2), 16); }); }
    function luminance(c) {
        var v = rvb(c).map(function (x) { x /= 255; return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4); });
        return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2];
    }
    function contraste(a, b) { a = luminance(a) + 0.05; b = luminance(b) + 0.05; return Math.max(a, b) / Math.min(a, b); }
    function texte(c) { return contraste(c, '#ffffff') >= 3 ? '#ffffff' : '#212529'; }
    function assombrir(c, p) { return '#' + rvb(c).map(function (x) { return ('0' + Math.round(x * (1 - p)).toString(16)).slice(-2); }).join(''); }
    function lisible(c) { for (var i = 0; i < 30 && contraste(c, '#ffffff') < 3; i++) { c = assombrir(c, 0.06); } return c; }

    function lire(champ) {
        var v = $.trim($('#' + champ).val()).toLowerCase();
        return /^#[0-9a-f]{6}$/.test(v) ? v : null;
    }
    function zone(nom, fond, couleur) { $('#charte-apercu [data-zone=' + nom + ']').css({backgroundColor: fond || 'transparent', color: couleur}); }

    function montrer() {
        var principale = lire('couleur_principale'), secondaire = lire('couleur_secondaire'), menu = lire('couleur_menu'), avis = [], faux = false;
        var p = principale || '#009aba', s = secondaire || (principale ? assombrir(p, 0.15) : '#007c96'), m = menu || '#343a40';
        zone('bandeau', p, texte(p));
        zone('bouton', p, texte(p));
        zone('survol', s, texte(s));
        zone('lien', null, lisible(p));
        zone('menu', m, texte(m));
        if (!principale) {
            zone('actif', '#fd7e14', '#212529');
        } else if (contraste(p, m) < 1.25) {
            zone('actif', texte(m) === '#ffffff' ? 'rgba(255,255,255,.25)' : 'rgba(0,0,0,.25)', texte(m));
        } else {
            zone('actif', p, texte(p));
        }
        $('.charte-code').each(function () {
            var v = $.trim($(this).val()), c = lire(this.id);
            $(this).css('border-color', v && !c ? '#dd4b39' : '');
            $('.charte-palette[data-champ=' + this.id + ']').val(c || $(this).data('origine'));
            if (v && !c) { faux = true; avis.push(@json(__('A color is written with # and six characters, for example #009aba.'))); }
        });
        if ((principale && contraste(principale, '#ffffff') < 3) || (secondaire && contraste(secondaire, '#ffffff') < 3)) {
            avis.push(@json(__('This color is too light to be read on white: links will be darkened.')));
        }
        $('#charte-avis').toggleClass('text-danger', faux).toggleClass('text-muted', !faux).text(avis.filter(function (a, i) { return avis.indexOf(a) === i; }).join(' '));
    }

    $('.charte-palette').on('input change', function () { $('#' + $(this).data('champ')).val(this.value); montrer(); });
    $('.charte-code').on('input', montrer);
    $('#charte-origine').on('click', function () { $('.charte-code').val(''); montrer(); });
    montrer();
});
</script>
