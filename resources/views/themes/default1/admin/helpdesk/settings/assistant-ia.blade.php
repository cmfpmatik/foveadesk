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
<h1>{{ __('AI assistance') }}</h1>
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
        <div class="card-header"><h3 class="card-title">{{ __('AI selection') }}</h3></div>
        <div class="card-body">
            <div class="row">
                @foreach(['texte' => [__('Texts'), 'fournisseur', 'modele', __('Suggestions, reply improvement and ticket preparation after a dictation.')], 'audio' => [__('Audio'), 'fournisseur_audio', 'audio', __('Transcription of dictations and recorded calls.')]] as $usage => $u)
                <div class="col-md-6 ia-usage" data-usage="{{ $usage }}">
                    <h5>{{ $u[0] }}</h5>
                    <p class="text-muted">{{ $u[3] }}</p>
                    <div class="form-group">
                        <label for="{{ $u[1] }}">{{ __('Provider') }}</label>
                        <select class="form-control ia-fournisseur" name="{{ $u[1] }}" id="{{ $u[1] }}">
                            @foreach($fournisseurs as $code => $f)
                            <option value="{{ $code }}" @if(old($u[1], $reglages[$u[1]]) == $code) selected @endif>{{ $f['nom'] }}{{ App\Services\AssistantIa::cleEnregistree($code) ? '' : ' ('.__('no saved key').')' }}</option>
                            @endforeach
                        </select>
                    </div>
                    @foreach($fournisseurs as $code => $f)
                    <div class="form-group ia-modele" data-fournisseur="{{ $code }}" data-cle="{{ App\Services\AssistantIa::cleEnregistree($code) ? 1 : 0 }}">
                        <label for="{{ $f[$u[2]] }}">{{ __(':provider model', ['provider' => $f['nom']]) }}</label>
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
        <div class="card-header"><h3 class="card-title">{{ __('API keys') }}</h3></div>
        <div class="card-body">
            <div class="row">
                @foreach($fournisseurs as $code => $f)
                <?php $a_cle = App\Services\AssistantIa::cleEnregistree($code); ?>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="{{ $f['cle'] }}">{{ __($code == 'scaleway' ? ':provider secret key' : ':provider key', ['provider' => $f['nom']]) }}</label>
                        <input type="password" class="form-control" name="{{ $f['cle'] }}" id="{{ $f['cle'] }}" autocomplete="new-password" placeholder="{{ $a_cle ? __('Key saved: leave empty to keep it') : __('No key saved') }}">
                        @if($a_cle)
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="supprimer_{{ $f['cle'] }}" id="supprimer_{{ $f['cle'] }}" value="1">
                            <label class="form-check-label" for="supprimer_{{ $f['cle'] }}">{{ __('Delete the saved key') }}</label>
                        </div>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
            <small class="text-muted">{{ __('Keys are encrypted and cannot be displayed afterwards.') }}</small>
        </div>
    </div>
    <div class="card card-light">
        <div class="card-header"><h3 class="card-title">{{ __('Automatic suggestion on assignment') }}</h3></div>
        <div class="card-body">
            <div class="form-check">
                <input type="checkbox" class="form-check-input" name="suggestion_active" id="suggestion_active" value="1" @if(old('_token') ? old('suggestion_active') : $reglages['suggestion_active']) checked @endif>
                <label class="form-check-label" for="suggestion_active"><strong>{{ __('Suggest a procedure when a ticket is assigned to an agent or a team') }}</strong></label>
            </div>
            <p class="text-muted">{{ __('The AI adds a private note to the ticket, only once per open ticket. The customer does not see it and receives nothing. The ticket content is sent to the provider chosen for texts; email addresses, French phone numbers and passwords announced as such are masked, but not names or the rest of the text.') }}</p>
            <div class="form-check form-group">
                <input type="checkbox" class="form-check-input" name="suggestion_brouillons" id="suggestion_brouillons" value="1" @if(old('_token') ? old('suggestion_brouillons') : $reglages['suggestion_brouillons']) checked @endif>
                <label class="form-check-label" for="suggestion_brouillons">{{ __('Also use unpublished knowledge base articles') }}</label>
            </div>
            <div class="form-group">
                <label for="consigne_suggestion">{{ __('Instruction given to the AI') }}</label>
                <textarea class="form-control" name="consigne_suggestion" id="consigne_suggestion" rows="8">{{ old('consigne_suggestion', $reglages['consigne_suggestion']) }}</textarea>
            </div>
            @if($reglages['dernier_resultat'])
            <?php $dernier = explode('|', $reglages['dernier_resultat'], 3); ?>
            <p class="mb-0 {{ $dernier[1] == 'ok' ? 'text-success' : 'text-danger' }}">{{ __('Last suggestion, :date:', ['date' => \Carbon\Carbon::parse($dernier[0])->setTimezone('Europe/Paris')->format('d/m/Y H:i')]) }} {{ $dernier[2] }}</p>
            @endif
        </div>
    </div>

    <div class="card card-light">
        <div class="card-header"><h3 class="card-title">{{ __('Text improvement by agents') }}</h3></div>
        <div class="card-body">
            <div class="form-group">
                <label for="consigne_detail">{{ __('Default instruction for the detail of a new ticket') }}</label>
                <textarea class="form-control" name="consigne_detail" id="consigne_detail" rows="4">{{ old('consigne_detail', $reglages['consigne_detail']) }}</textarea>
            </div>
            <div class="form-group">
                <label for="consigne_reponse">{{ __('Default instruction for a reply to the customer') }}</label>
                <textarea class="form-control" name="consigne_reponse" id="consigne_reponse" rows="4">{{ old('consigne_reponse', $reglages['consigne_reponse']) }}</textarea>
            </div>
            <small class="text-muted">{{ __('Each agent can change the instruction on the ticket page, for that time only.') }}</small>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
        </div>
    </div>
</form>

<form method="POST" action="{{ route('assistant-ia.tester') }}" class="mb-3">
    @csrf
    <button type="submit" name="usage" value="texte" class="btn btn-default" @if(!App\Services\AssistantIa::cleEnregistree($reglages['fournisseur'])) disabled @endif>{{ __('Test texts') }}</button>
    <button type="submit" name="usage" value="audio" class="btn btn-default" @if(!App\Services\AssistantIa::cleEnregistree($reglages['fournisseur_audio'])) disabled @endif>{{ __('Test audio') }}</button>
    <small class="text-muted">{{ __('The test uses the saved settings and sends no customer data.') }}</small>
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
            etat.textContent = @js(__('No model of this type for this key: enter its name.'));
            return;
        }
        var menu = document.createElement('select');
        menu.className = 'form-control mb-1';
        menu.setAttribute('aria-label', bloc.querySelector('label').textContent);
        if (champ.value && !modeles.some(function (m) { return m.id == champ.value; })) {
            option(menu, champ.value, champ.value + ' (' + @js(__('not in the list')) + ')');
        }
        var courants = document.createElement('optgroup'), dates = document.createElement('optgroup');
        courants.label = @js(__('Available models'));
        dates.label = @js(__('Dated versions'));
        modeles.forEach(function (m) {
            option(/-\d{4}(-\d{2}-\d{2})?$/.test(m.id) ? dates : courants, m.id, m.id + (m.retrait ? ' (' + @js(__('retired on :date')).replace(':date', m.retrait) + ')' : ''));
        });
        [courants, dates].forEach(function (g) {
            if (g.children.length) {
                menu.appendChild(g);
            }
        });
        option(menu, '', @js(__('Other: enter the name…')));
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
            dire(@js(__('Save the key to choose the model from a list.')));
            return;
        }
        dire(@js(__('Reading the available models…')));
        fetch(adresse.replace('CODE', code), {headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}, credentials: 'same-origin'})
            .then(function (r) { return r.json(); })
            .then(function (r) {
                if (!r.texte) {
                    throw new Error(r.erreur || '');
                }
                blocs.forEach(function (b) { liste(b, r[b.closest('.ia-usage').dataset.usage]); });
            })
            .catch(function (e) {
                dire(@js(__('List unavailable, enter the model name.')) + ' ' + (e instanceof SyntaxError ? '' : e.message));
            });
    });
});
</script>
@stop
