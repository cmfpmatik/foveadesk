@extends('themes.default1.admin.layout.admin')

@section('Tickets')
class="nav-link active"
@stop

@section('ticket-menu-parent')
class="nav-item menu-open"
@stop

@section('ticket-menu-open')
class="nav nav-treeview menu-open"
@stop

@section('assistant-ia')
class="nav-link active"
@stop

@section('PageHeader')
<h1>Assistance IA</h1>
@stop

@section('content')
@if (count($errors) > 0)
<div class="alert alert-danger">
    <ul class="mb-0">
        @foreach (array_unique($errors->all()) as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif
@if(Session::has('success'))
<div class="alert alert-success alert-dismissable">
    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
    <i class="fa fa-check-circle"></i> {{ Session::get('success') }}
</div>
@endif
@if(Session::has('fails'))
<div class="alert alert-danger alert-dismissable">
    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
    <i class="fa fa-ban"></i> {!! Session::get('fails') !!}
</div>
@endif

<form method="POST" action="{{ route('assistant-ia.enregistrer') }}" autocomplete="off">
    @csrf
    <div class="card card-light">
        <div class="card-header"><h3 class="card-title">Choix de l'IA</h3></div>
        <div class="card-body">
            <div class="row">
                @foreach(['texte' => ['Textes', 'fournisseur', 'modele', 'Suggestions, amélioration des réponses et préparation du ticket après une dictée.'], 'audio' => ['Audio', 'fournisseur_audio', 'audio', 'Transcription des dictées et des appels enregistrés.']] as $usage => $u)
                <div class="col-md-6 ia-usage" data-usage="{{ $usage }}">
                    <h5>{{ $u[0] }}</h5>
                    <p class="text-muted">{{ $u[3] }}</p>
                    <div class="form-group">
                        <label for="{{ $u[1] }}">Fournisseur</label>
                        <select class="form-control ia-fournisseur" name="{{ $u[1] }}" id="{{ $u[1] }}">
                            @foreach($fournisseurs as $code => $f)
                            <option value="{{ $code }}" @if(old($u[1], $reglages[$u[1]]) == $code) selected @endif>{{ $f['nom'] }}{{ App\Services\AssistantIa::cleEnregistree($code) ? '' : ' (aucune clé enregistrée)' }}</option>
                            @endforeach
                        </select>
                    </div>
                    @foreach($fournisseurs as $code => $f)
                    <div class="form-group ia-modele" data-fournisseur="{{ $code }}" data-cle="{{ App\Services\AssistantIa::cleEnregistree($code) ? 1 : 0 }}">
                        <label for="{{ $f[$u[2]] }}">Modèle {{ $f['nom'] }}</label>
                        <input type="text" class="form-control" name="{{ $f[$u[2]] }}" id="{{ $f[$u[2]] }}" maxlength="100" value="{{ old($f[$u[2]], $reglages[$f[$u[2]]]) }}">
                        <small class="text-muted ia-etat"></small>
                    </div>
                    @endforeach
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card card-light">
        <div class="card-header"><h3 class="card-title">Clés API</h3></div>
        <div class="card-body">
            <div class="row">
                @foreach($fournisseurs as $code => $f)
                <?php $a_cle = App\Services\AssistantIa::cleEnregistree($code); ?>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="{{ $f['cle'] }}">{{ $code == 'scaleway' ? 'Clé secrète Scaleway' : 'Clé '.$f['nom'] }}</label>
                        <input type="password" class="form-control" name="{{ $f['cle'] }}" id="{{ $f['cle'] }}" autocomplete="new-password" placeholder="{{ $a_cle ? 'Clé enregistrée : laissez vide pour la conserver' : 'Aucune clé enregistrée' }}">
                        @if($a_cle)
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="supprimer_{{ $f['cle'] }}" id="supprimer_{{ $f['cle'] }}" value="1">
                            <label class="form-check-label" for="supprimer_{{ $f['cle'] }}">Supprimer la clé enregistrée</label>
                        </div>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
            <small class="text-muted">Les clés sont chiffrées et ne peuvent plus être affichées ensuite.</small>
        </div>
    </div>
    <div class="card card-light">
        <div class="card-header"><h3 class="card-title">Suggestion automatique à l'affectation</h3></div>
        <div class="card-body">
            <div class="form-check">
                <input type="checkbox" class="form-check-input" name="suggestion_active" id="suggestion_active" value="1" @if(old('_token') ? old('suggestion_active') : $reglages['suggestion_active']) checked @endif>
                <label class="form-check-label" for="suggestion_active"><strong>Proposer une marche à suivre quand un ticket est affecté à un agent ou à une équipe</strong></label>
            </div>
            <p class="text-muted">L'IA ajoute une note privée au ticket, une seule fois par ticket ouvert. Le client ne la voit pas et ne reçoit rien. Le contenu du ticket est envoyé au fournisseur choisi pour les textes ; les adresses e-mail, les numéros de téléphone français et les mots de passe annoncés comme tels sont masqués, pas les noms ni le reste du texte.</p>
            <div class="form-check form-group">
                <input type="checkbox" class="form-check-input" name="suggestion_brouillons" id="suggestion_brouillons" value="1" @if(old('_token') ? old('suggestion_brouillons') : $reglages['suggestion_brouillons']) checked @endif>
                <label class="form-check-label" for="suggestion_brouillons">Utiliser aussi les articles non publiés de la base de connaissances</label>
            </div>
            <div class="form-group">
                <label for="consigne_suggestion">Consigne donnée à l'IA</label>
                <textarea class="form-control" name="consigne_suggestion" id="consigne_suggestion" rows="8">{{ old('consigne_suggestion', $reglages['consigne_suggestion']) }}</textarea>
            </div>
            @if($reglages['dernier_resultat'])
            <?php $dernier = explode('|', $reglages['dernier_resultat'], 3); ?>
            <p class="mb-0 {{ $dernier[1] == 'ok' ? 'text-success' : 'text-danger' }}">Dernière suggestion, le {{ \Carbon\Carbon::parse($dernier[0])->setTimezone('Europe/Paris')->format('d/m/Y à H:i') }} : {{ $dernier[2] }}</p>
            @endif
        </div>
    </div>

    <div class="card card-light">
        <div class="card-header"><h3 class="card-title">Amélioration des textes par les agents</h3></div>
        <div class="card-body">
            <div class="form-group">
                <label for="consigne_detail">Consigne par défaut pour le détail d'un nouveau ticket</label>
                <textarea class="form-control" name="consigne_detail" id="consigne_detail" rows="4">{{ old('consigne_detail', $reglages['consigne_detail']) }}</textarea>
            </div>
            <div class="form-group">
                <label for="consigne_reponse">Consigne par défaut pour une réponse au client</label>
                <textarea class="form-control" name="consigne_reponse" id="consigne_reponse" rows="4">{{ old('consigne_reponse', $reglages['consigne_reponse']) }}</textarea>
            </div>
            <small class="text-muted">Chaque agent peut modifier la consigne sur la page du ticket, pour cette fois seulement.</small>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">Enregistrer</button>
        </div>
    </div>
</form>

<form method="POST" action="{{ route('assistant-ia.tester') }}" class="mb-3">
    @csrf
    <button type="submit" name="usage" value="texte" class="btn btn-default" @if(!App\Services\AssistantIa::cleEnregistree($reglages['fournisseur'])) disabled @endif>Tester les textes</button>
    <button type="submit" name="usage" value="audio" class="btn btn-default" @if(!App\Services\AssistantIa::cleEnregistree($reglages['fournisseur_audio'])) disabled @endif>Tester l'audio</button>
    <small class="text-muted">Le test porte sur les réglages enregistrés et n'envoie aucune donnée client.</small>
</form>

<script>
// Le champ de saisie reste la référence : la liste ne fait que le remplir, il sert encore si elle est indisponible.
document.addEventListener('DOMContentLoaded', function () {
    var adresse = {!! json_encode(route('assistant-ia.modeles', 'CODE')) !!};

    document.querySelectorAll('.ia-usage').forEach(function (usage) {
        var choix = usage.querySelector('.ia-fournisseur');
        function montrer() {
            usage.querySelectorAll('.ia-modele').forEach(function (bloc) {
                bloc.style.display = bloc.dataset.fournisseur == choix.value ? '' : 'none';
            });
        }
        choix.addEventListener('change', montrer);
        montrer();
    });

    function option(parent, valeur, texte) {
        var o = document.createElement('option');
        o.value = valeur;
        o.textContent = texte;
        parent.appendChild(o);
    }

    function liste(bloc, modeles) {
        var champ = bloc.querySelector('input'), etat = bloc.querySelector('.ia-etat');
        if (!modeles.length) {
            etat.textContent = 'Aucun modèle de ce type pour cette clé : saisissez son nom.';
            return;
        }
        var menu = document.createElement('select');
        menu.className = 'form-control mb-1';
        menu.setAttribute('aria-label', bloc.querySelector('label').textContent);
        if (champ.value && !modeles.some(function (m) { return m.id == champ.value; })) {
            option(menu, champ.value, champ.value + ' (absent de la liste)');
        }
        var courants = document.createElement('optgroup'), dates = document.createElement('optgroup');
        courants.label = 'Modèles disponibles';
        dates.label = 'Versions datées';
        modeles.forEach(function (m) {
            option(/-\d{4}(-\d{2}-\d{2})?$/.test(m.id) ? dates : courants, m.id, m.id + (m.retrait ? ' (retrait le ' + m.retrait + ')' : ''));
        });
        [courants, dates].forEach(function (g) {
            if (g.children.length) {
                menu.appendChild(g);
            }
        });
        option(menu, '', 'Autre : saisir le nom…');
        menu.value = champ.value;
        menu.addEventListener('change', function () {
            champ.style.display = menu.value ? 'none' : '';
            if (menu.value) {
                champ.value = menu.value;
            } else {
                champ.focus();
                champ.select();
            }
        });
        champ.style.display = menu.value ? 'none' : '';
        champ.parentNode.insertBefore(menu, champ);
        etat.textContent = '';
    }

    @json(array_keys($fournisseurs)).forEach(function (code) {
        var blocs = document.querySelectorAll('.ia-modele[data-fournisseur="' + code + '"]');
        function dire(texte) {
            blocs.forEach(function (b) { b.querySelector('.ia-etat').textContent = texte; });
        }
        if (blocs[0].dataset.cle != '1') {
            dire('Enregistrez la clé pour choisir le modèle dans une liste.');
            return;
        }
        dire('Lecture des modèles disponibles…');
        fetch(adresse.replace('CODE', code), {headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}, credentials: 'same-origin'})
            .then(function (r) { return r.json(); })
            .then(function (r) {
                if (!r.texte) {
                    throw new Error(r.erreur || '');
                }
                blocs.forEach(function (b) { liste(b, r[b.closest('.ia-usage').dataset.usage]); });
            })
            .catch(function (e) {
                dire('Liste indisponible, saisissez le nom du modèle. ' + (e instanceof SyntaxError ? '' : e.message));
            });
    });
});
</script>
@stop
