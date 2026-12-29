@extends('themes.default1.agent.layout.agent')
@section('Users')
class="nav-link active"
@stop
@section('organizations')
class="nav-link active"
@stop
@section('PageHeader')
<h1>{{ __('Time credit') }} : {{ $client->name }}</h1>
@stop
@section('content')
@foreach(['success' => 'success', 'fails' => 'danger'] as $cle => $couleur)
@if(Session::has($cle))
<div class="alert alert-{{ $couleur }}">{{ Session::get($cle) }}</div>
@endif
@endforeach
<p><a href="{{ route('organizations.show', $client->id) }}" class="btn btn-default btn-sm"><i class="fas fa-building"></i> {{ __('Organization page') }}</a> <a href="{{ route('report.temps') }}" class="btn btn-default btn-sm"><i class="fas fa-stopwatch"></i> {{ __('Time spent report') }}</a></p>
<div class="card"><div class="card-body p-3">
    <small class="text-muted">{{ __('Remaining credit') }}</small>
    <div class="h4 mb-0 {{ $solde === null ? 'text-muted' : 'text-'.App\Services\TempsPasse::couleur($solde) }}">{{ $solde === null ? __('No time credit') : App\Services\TempsPasse::duree($solde) }}</div>
</div></div>
<div class="card card-light">
    <div class="card-header"><h3 class="card-title">{{ __('Credits') }}</h3></div>
    <div class="card-body">
        @if($admin)
        <form method="POST" action="{{ route('temps.crediter', $client->id) }}" class="form-row align-items-end">
            @csrf
            <div class="col-md-2 col-6 form-group"><label for="sens">{{ __('Operation') }}</label><select class="form-control" id="sens" name="sens"><option value="ajout">{{ __('Add') }}</option><option value="retrait" @if(old('sens') == 'retrait') selected @endif>{{ __('Remove') }}</option></select></div>
            <div class="col-md-1 col-3 form-group"><label for="heures">{{ __('Hours') }}</label><input type="number" class="form-control" id="heures" name="heures" min="0" max="1000" value="{{ old('heures') }}"></div>
            <div class="col-md-1 col-3 form-group"><label for="minutes">{{ __('Min') }}</label><input type="number" class="form-control" id="minutes" name="minutes" min="0" max="59" value="{{ old('minutes') }}"></div>
            <div class="col-md-3 col-6 form-group"><label for="jour">{{ __('Date') }}</label><input type="date" class="form-control" id="jour" name="jour" value="{{ old('jour', now('Europe/Paris')->format('Y-m-d')) }}" required></div>
            <div class="col-md-3 col-6 form-group"><label for="libelle">{{ __('Label') }}</label><input type="text" class="form-control" id="libelle" name="libelle" maxlength="200" placeholder="{{ __('Invoice, contract…') }}" value="{{ old('libelle') }}"></div>
            <div class="col-md-2 form-group"><button type="submit" class="btn btn-primary">{{ __('Save') }}</button></div>
        </form>
        @endif
        <table class="table table-sm mb-0">
            <tbody>
                @forelse($credits as $c)
                <tr>
                    <td class="text-nowrap">{{ date('d/m/Y', strtotime($c->jour)) }}</td>
                    <td class="text-nowrap">{{ $c->minutes > 0 ? '+ ' : '' }}{{ App\Services\TempsPasse::duree($c->minutes) }}</td>
                    <td style="overflow-wrap: anywhere;">{{ $c->libelle }}</td>
                    <td class="text-muted">{{ App\Services\TempsPasse::technicien($c) }}</td>
                    <td class="text-right">
                        @if($admin)
                        <form method="POST" action="{{ route('temps.credit.supprimer', [$client->id, $c->id]) }}" onsubmit="return confirm(@js(__('Delete this credit line?')))">
                            @csrf
                            <button type="submit" class="btn btn-default btn-xs" title="{{ __('Delete') }}" aria-label="{{ __('Delete this credit line') }}"><i class="fas fa-trash text-danger"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td class="text-muted">{{ __('No credit saved.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="card card-light">
    <div class="card-header"><h3 class="card-title">{{ __('Time spent') }}</h3><div class="card-tools">{!! $lignes->render() !!}</div></div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-sm table-striped mb-0">
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Ticket') }}</th><th>{{ __('Technician') }}</th><th class="text-right">{{ __('Duration') }}</th><th>{{ __('Counted as') }}</th><th>{{ __('Work done') }}</th></tr></thead>
            <tbody>
                @forelse($lignes as $l)
                <?php $voit = $visibles === null || isset($visibles[$l->ticket_id]); ?>
                <tr>
                    <td class="text-nowrap">{{ date('d/m/Y', strtotime($l->jour)) }}</td>
                    <td class="text-nowrap">@if($voit && $l->ticket)<a href="{{ route('ticket.thread', $l->ticket) }}">#{{ $l->ticket_numero }}</a>@elseif($voit)#{{ $l->ticket_numero }}@else<span class="text-muted">{{ __('Other department') }}</span>@endif</td>
                    <td>{{ App\Services\TempsPasse::technicien($l) }}</td>
                    <td class="text-right text-nowrap">{{ App\Services\TempsPasse::duree($l->minutes) }}</td>
                    <td>{{ App\Services\TempsPasse::types()[$l->type] ?? $l->type }}</td>
                    <td style="overflow-wrap: anywhere;">{{ $voit ? $l->commentaire : '' }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-muted">{{ __('No time entered.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
