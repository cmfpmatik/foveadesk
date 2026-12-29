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

@section('suivi-clients')
class="nav-link active"
@stop

@section('PageHeader')
<h1>{{ __('Customer follow-up') }}</h1>
@stop

@section('content')
<?php
$coche = function ($nom) use ($reglages) {
    return (old('_token') ? old($nom) : $reglages[$nom]) == '1' ? 'checked' : '';
};
$choix_statuts = array_map('intval', (array) old('relance_statuts', App\Services\SuiviClients::statuts()));
$choix_exclus = array_map('intval', old('_token') ? (array) old('relance_exclus', []) : App\Services\SuiviClients::exclus());
?>
@if (count($errors) > 0)
<div class="alert alert-danger">
    <ul class="mb-0">
        @foreach (array_unique($errors->all()) as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif
@foreach(['success' => 'success', 'fails' => 'danger'] as $cle => $couleur)
@if(Session::has($cle))
<div class="alert alert-{{ $couleur }}">{{ Session::get($cle) }}</div>
@endif
@endforeach

<form method="POST" action="{{ route('suivi-clients.enregistrer') }}">
    @csrf
    <div class="card card-light">
        <div class="card-header"><h3 class="card-title">{{ __('Reminders to customers who no longer reply') }}</h3></div>
        <div class="card-body">
            <div class="form-check">
                <input type="checkbox" class="form-check-input" name="relance_active" id="relance_active" value="1" {{ $coche('relance_active') }}>
                <label class="form-check-label" for="relance_active"><strong>{{ __('Remind customers automatically by email') }}</strong></label>
            </div>
            <p class="text-muted">{{ __('Only replies sent after activation count: older tickets are not reminded. Emails leave on weekdays between 9 am and 6 pm. No ticket is closed automatically.') }}</p>
            <div class="form-row">
                <div class="col-md-6 form-group">
                    <label for="relance_delai">{{ __('First reminder, days after our reply') }}</label>
                    <input type="number" class="form-control" name="relance_delai" id="relance_delai" min="1" max="90" value="{{ old('relance_delai', $reglages['relance_delai']) }}" required>
                </div>
                <div class="col-md-6 form-group">
                    <label for="relance_delai2">{{ __('Closing proposal, days after the first reminder') }}</label>
                    <input type="number" class="form-control" name="relance_delai2" id="relance_delai2" min="1" max="90" value="{{ old('relance_delai2', $reglages['relance_delai2']) }}" required>
                </div>
                @foreach([1 => __('Text of the first reminder'), 2 => __('Text of the closing proposal')] as $etape => $libelle)
                <div class="col-md-6 form-group">
                    <label for="relance_message{{ $etape }}">{{ $libelle }}</label>
                    <textarea class="form-control texte-simple" name="relance_message{{ $etape }}" id="relance_message{{ $etape }}" rows="5" maxlength="2000">{{ old('relance_message'.$etape, App\Services\SuiviClients::message($etape)) }}</textarea>
                </div>
                @endforeach
            </div>
            <p class="text-muted">{{ __('The greeting, the request number and the link to the ticket are added automatically. Empty the field to get the default text back.') }}</p>
            <div class="form-row">
                <div class="col-md-6 form-group">
                    <label>{{ __('Ticket statuses concerned') }}</label>
                    @foreach($statuts as $id => $nom)
                    <div class="form-check"><input type="checkbox" class="form-check-input" name="relance_statuts[]" id="statut{{ $id }}" value="{{ $id }}" @if(in_array($id, $choix_statuts)) checked @endif><label class="form-check-label" for="statut{{ $id }}">{{ $nom }}</label></div>
                    @endforeach
                </div>
                <div class="col-md-6 form-group">
                    <label>{{ __('Departments never reminded') }}</label>
                    @foreach($departements as $id => $nom)
                    <div class="form-check"><input type="checkbox" class="form-check-input" name="relance_exclus[]" id="exclu{{ $id }}" value="{{ $id }}" @if(in_array($id, $choix_exclus)) checked @endif><label class="form-check-label" for="exclu{{ $id }}">{{ $nom }}</label></div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="card card-light">
        <div class="card-header"><h3 class="card-title">{{ __('Time credit') }}</h3></div>
        <div class="card-body">
            <div class="form-check">
                <input type="checkbox" class="form-check-input" name="credit_active" id="credit_active" value="1" {{ $coche('credit_active') }}>
                <label class="form-check-label" for="credit_active"><strong>{{ __('Send an alert when a time credit is low') }}</strong></label>
            </div>
            <p class="text-muted">{{ __('One email when the credit goes below the threshold, another when it is used up. The customer does not receive it.') }}</p>
            <div class="form-row">
                <div class="col-md-4 form-group">
                    <label for="credit_heures">{{ __('Threshold, in hours') }}</label>
                    <input type="number" class="form-control" name="credit_heures" id="credit_heures" min="1" max="200" value="{{ old('credit_heures', intdiv((int) $reglages['credit_seuil'], 60)) }}" required>
                </div>
                <div class="col-md-8 form-group">
                    <label for="credit_destinataires">{{ __('Recipients of the alert') }}</label>
                    <input type="text" class="form-control" name="credit_destinataires" id="credit_destinataires" maxlength="1000" value="{{ old('credit_destinataires', $reglages['credit_destinataires']) }}">
                    <small class="text-muted">{{ __('Several addresses: separate them with commas.') }}</small>
                </div>
            </div>
            <div class="form-check">
                <input type="checkbox" class="form-check-input" name="credit_client" id="credit_client" value="1" {{ $coche('credit_client') }}>
                <label class="form-check-label" for="credit_client"><strong>{{ __('Show customers their time credit') }}</strong></label>
            </div>
            <p class="text-muted">{{ __('In their area, customers with a credit see the remaining time, the credits and the time deducted. They only recognize their own requests; the organization manager sees the numbers of all of them.') }}</p>
            <div class="form-check">
                <input type="checkbox" class="form-check-input" name="credit_commentaires" id="credit_commentaires" value="1" {{ $coche('credit_commentaires') }}>
                <label class="form-check-label" for="credit_commentaires">{{ __('Also show them the "Work done" and the credit labels') }}</label>
            </div>
            <p class="text-muted mb-0">{{ __('Check first that technicians write nothing confidential there.') }}</p>
        </div>
        <div class="card-footer"><button type="submit" class="btn btn-primary">{{ __('Save') }}</button></div>
    </div>
</form>

<form method="POST" action="{{ route('suivi-clients.essayer') }}" class="mb-3">
    @csrf
    <button type="submit" class="btn btn-default">{{ __('Send me both messages') }}</button>
    <small class="text-muted">{{ __('Sent to :email only, with the saved texts.', ['email' => Auth::user()->email]) }}</small>
</form>

@if($reglages['relance_active'] === '1')
<div class="card card-light" id="relances-a-venir">
    <div class="card-header"><h3 class="card-title">{{ __('Upcoming reminders') }} ({{ count($aVenir) }})</h3></div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-sm mb-0">
            <tbody>
                @forelse($aVenir->take(50) as $r)
                <tr>
                    <td class="text-nowrap">{{ $r->prevue->max(now())->format('d/m/Y') }}</td>
                    <td class="text-nowrap"><a href="{{ route('ticket.thread', $r->id) }}">#{{ $r->ticket_number }}</a></td>
                    <td>{{ App\Services\SuiviClients::nom($r) }}</td>
                    <td>{{ __($r->etape == 1 ? 'First reminder' : 'Closing proposal') }}</td>
                </tr>
                @empty
                <tr><td class="text-muted">{{ __('No reminder planned.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@stop
