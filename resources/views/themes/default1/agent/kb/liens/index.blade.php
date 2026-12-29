@extends('themes.default1.agent.layout.agent')

@extends('themes.default1.agent.layout.sidebar')

@section('Tools')
class="nav-link active"
@stop

@section('liens')
class="nav-link active"
@stop

@section('PageHeader')
<h1>{{ Lang::get('lang.liens_utiles') }}</h1>
@stop

@section('content')
<style>
    .liens-barre { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 10px; justify-content: space-between; margin-bottom: 20px; }
    .liens-recherche { position: relative; flex: 1 1 240px; max-width: 420px; }
    .liens-recherche i { position: absolute; left: 12px; top: 12px; color: #6c757d; }
    .liens-recherche input { padding-left: 36px; }
    .liens-rubrique { margin-bottom: 28px; }
    .liens-titre { display: flex; align-items: center; margin-bottom: 10px; }
    .liens-titre h2 { font-size: 1.1rem; font-weight: 600; margin: 0 8px 0 0; }
    .liens-grille { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(260px, 100%), 1fr)); gap: 12px; }
    .lien-tuile { position: relative; display: flex; align-items: center; min-width: 0; padding: 14px 6px 14px 14px; background: #fff; border: 1px solid #dee2e6; border-radius: 8px; transition: border-color .15s, box-shadow .15s; }
    .lien-tuile:hover, .lien-tuile:focus-within { border-color: #adb5bd; box-shadow: 0 3px 10px rgba(0, 0, 0, .1); }
    .lien-icone { flex: none; display: flex; align-items: center; justify-content: center; width: 44px; height: 44px; margin-right: 12px; border-radius: 8px; color: #fff; font-size: 1.2rem; font-weight: 600; overflow: hidden; }
    .lien-icone.avec-image { background: #f4f6f9 !important; }
    .lien-icone img { width: 28px; height: 28px; object-fit: contain; }
    .lien-texte { flex: 1; min-width: 0; }
    .lien-nom { display: block; color: #212529; font-weight: 600; overflow-wrap: anywhere; }
    .lien-nom:hover { color: #212529; }
    .lien-description { font-size: .875rem; overflow-wrap: anywhere; }
    .lien-hote { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .lien-menu { position: relative; z-index: 2; align-self: flex-start; }
    .lien-menu.show { z-index: 3; }
    .lien-menu form { margin: 0; }
    .lien-ajout { justify-content: center; min-height: 74px; border-style: dashed; background: transparent; color: #5a6268; }
</style>
@if(Session::has('success'))
<div class="alert alert-success alert-dismissable">
    <i class="fas fa-check-circle"></i>
    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
    {{ Session::get('success') }}
</div>
@endif
@if(Session::has('fails'))
<div class="alert alert-danger alert-dismissable">
    <i class="fas fa-ban"></i>
    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
    {{ Session::get('fails') }}
</div>
@endif
<div class="liens-barre">
    <div class="liens-recherche">
        @if($liens->isNotEmpty())
        <i class="fas fa-search" aria-hidden="true"></i>
        <input type="search" class="form-control" id="liens-filtre" autocomplete="off" placeholder="{{ __('Search for a link…') }}" aria-label="{{ __('Search for a link…') }}">
        @endif
    </div>
    <a href="{{ route('liens-utiles.create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> {{ Lang::get('lang.lien_ajouter') }}</a>
</div>
<p id="liens-rien" class="text-muted" role="status" hidden>{{ __('No link matches your search.') }}</p>
@foreach($rubriques as $rubrique)
<section class="liens-rubrique">
    <div class="liens-titre">
        <h2>{{ $rubrique }}</h2>
        <span class="badge badge-secondary">{{ count($liens->get($rubrique, [])) }}</span>
        <a href="{{ route('liens-utiles.create', ['rubrique' => $rubrique]) }}" class="btn btn-tool" title="{{ Lang::get('lang.lien_ajouter') }}" aria-label="{{ Lang::get('lang.lien_ajouter') }} : {{ $rubrique }}"><i class="fas fa-plus"></i></a>
    </div>
    <div class="liens-grille">
        @forelse($liens->get($rubrique, []) as $lien)
        <div class="lien-tuile" data-texte="{{ $lien->nom }} {{ $lien->description }} {{ $lien->hote }} {{ $rubrique }}">
            <span class="lien-icone {{ $lien->icone ? 'avec-image' : '' }}" style="background: hsl({{ $lien->teinte }}, 45%, 38%)" aria-hidden="true"
                @if($lien->icone_a_chercher) data-chercher="{{ route('liens-utiles.icone', $lien->id) }}" @endif
                @if(!$lien->icone) data-favicon="{{ $lien->favicon }}" @endif>@if($lien->icone)<img src="{{ $lien->icone }}" alt="">@else{{ $lien->initiale }}@endif</span>
            <div class="lien-texte">
                <a href="{{ $lien->url }}" class="lien-nom stretched-link" target="_blank" rel="noopener noreferrer" title="{{ \Illuminate\Support\Str::limit($lien->url, 200) }}">{{ $lien->nom }}</a>
                @if($lien->description)
                <div class="lien-description">{{ $lien->description }}</div>
                @endif
                <small class="lien-hote text-muted">{{ $lien->hote }}</small>
            </div>
            <div class="lien-menu dropdown">
                <button type="button" class="btn btn-tool" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="{{ __('Options') }}" aria-label="{{ __('Options') }} : {{ $lien->nom }}"><i class="fas fa-ellipsis-v"></i></button>
                <div class="dropdown-menu dropdown-menu-right">
                    <a href="{{ route('liens-utiles.edit', $lien->id) }}" class="dropdown-item"><i class="fas fa-edit mr-2"></i>{{ Lang::get('lang.edit') }}</a>
                    <form method="POST" action="{{ route('liens-utiles.destroy', $lien->id) }}" onsubmit="return confirm(this.dataset.question)" data-question="{{ Lang::get('lang.lien_confirmer', ['nom' => $lien->nom]) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="dropdown-item text-danger"><i class="fas fa-trash mr-2"></i>{{ Lang::get('lang.delete') }}</button>
                    </form>
                </div>
            </div>
        </div>
        @empty
        <a href="{{ route('liens-utiles.create', ['rubrique' => $rubrique]) }}" class="lien-tuile lien-ajout"><i class="fas fa-plus mr-2"></i>{{ Lang::get('lang.lien_ajouter') }}</a>
        @endforelse
    </div>
</section>
@endforeach
<script>
(function () {
    // Icônes : celle gardée par le serveur, sinon celle que le navigateur peut lire, sinon l'initiale
    function afficher(pastille, adresse, echec) {
        var image = new Image();
        image.alt = '';
        image.referrerPolicy = 'no-referrer';
        image.onload = function () {
            pastille.textContent = '';
            pastille.appendChild(image);
            pastille.classList.add('avec-image');
        };
        image.onerror = echec || function () {};
        image.src = adresse;
    }
    function parNavigateur(pastille) {
        if (pastille.dataset.favicon) { afficher(pastille, pastille.dataset.favicon); }
    }
    var attente = [].slice.call(document.querySelectorAll('.lien-icone[data-chercher]'));
    function suivante() {
        var pastille = attente.shift();
        if (!pastille) { return; }
        fetch(pastille.dataset.chercher, {
            method: 'POST',
            headers: {'X-CSRF-TOKEN': @js(csrf_token()), 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}
        }).then(function (r) { return r.ok ? r.json() : {}; }).catch(function () { return {}; }).then(function (r) {
            if (r.icone) { afficher(pastille, r.icone, function () { parNavigateur(pastille); }); } else { parNavigateur(pastille); }
            suivante();
        });
    }
    suivante();
    suivante();
    document.querySelectorAll('.lien-icone[data-favicon]:not([data-chercher])').forEach(parNavigateur);

    var filtre = document.getElementById('liens-filtre');
    if (!filtre) { return; }
    function simple(texte) { return texte.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); }
    filtre.addEventListener('input', function () {
        var mots = simple(filtre.value).split(/\s+/).filter(Boolean), total = 0;
        document.querySelectorAll('.liens-rubrique').forEach(function (rubrique) {
            var vus = 0;
            rubrique.querySelectorAll('.lien-tuile[data-texte]').forEach(function (tuile) {
                var texte = simple(tuile.dataset.texte);
                var vu = mots.every(function (mot) { return texte.indexOf(mot) !== -1; });
                tuile.style.display = vu ? '' : 'none';
                if (vu) { vus++; }
            });
            rubrique.hidden = mots.length > 0 && !vus;
            total += vus;
        });
        document.getElementById('liens-rien').hidden = !mots.length || total > 0;
    });
})();
</script>
@stop
