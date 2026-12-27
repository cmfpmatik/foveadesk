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
        <div class="card-header"><h3 class="card-title">Connexion à OpenAI</h3></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 form-group">
                    <label for="cle_api">Clé API</label>
                    <input type="password" class="form-control" name="cle_api" id="cle_api" autocomplete="new-password" placeholder="{{ $cle_enregistree ? 'Clé enregistrée : laissez vide pour la conserver' : 'Aucune clé enregistrée' }}">
                    <small class="text-muted">La clé est chiffrée et ne peut plus être affichée ensuite.</small>
                    @if($cle_enregistree)
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" name="supprimer_cle" id="supprimer_cle" value="1">
                        <label class="form-check-label" for="supprimer_cle">Supprimer la clé enregistrée</label>
                    </div>
                    @endif
                </div>
                <div class="col-md-6 form-group">
                    <label for="modele">Modèle</label>
                    <input type="text" class="form-control" name="modele" id="modele" value="{{ old('modele', $reglages['modele']) }}">
                    <small class="text-muted">Nom exact du modèle OpenAI, utilisé pour toutes les fonctions ci-dessous.</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-light">
        <div class="card-header"><h3 class="card-title">Suggestion automatique à l'affectation</h3></div>
        <div class="card-body">
            <div class="form-check">
                <input type="checkbox" class="form-check-input" name="suggestion_active" id="suggestion_active" value="1" @if(old('_token') ? old('suggestion_active') : $reglages['suggestion_active']) checked @endif>
                <label class="form-check-label" for="suggestion_active"><strong>Proposer une marche à suivre quand un ticket est affecté à un agent ou à une équipe</strong></label>
            </div>
            <p class="text-muted">L'IA ajoute une note privée au ticket, une seule fois par ticket ouvert. Le client ne la voit pas et ne reçoit rien. Le contenu du ticket est envoyé à OpenAI ; les adresses e-mail, les numéros de téléphone français et les mots de passe annoncés comme tels sont masqués, pas les noms ni le reste du texte.</p>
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

<form method="POST" action="{{ route('assistant-ia.tester') }}">
    @csrf
    <button type="submit" class="btn btn-default" @if(!$cle_enregistree) disabled @endif>Tester la connexion</button>
    <small class="text-muted">Teste la clé et le modèle enregistrés, sans envoyer de donnée client.</small>
</form>
@stop
