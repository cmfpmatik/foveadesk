@extends('themes.default1.agent.layout.agent')
@section('sidebar')
@include('themes.default1.agent.helpdesk.report.menu')
@stop
@section('Report')
class="nav-link active"
@stop
@section('PageHeader')
<h1>{{ $par == 'agent' ? __('Statistics by agent') : __('Statistics by department') }}</h1>
@stop
@section('content')
<style>.stats-agents td { white-space: nowrap; } .stats-agents th { vertical-align: bottom; } .stats-agents td, .stats-agents th { padding: .5rem; }</style>
<?php $adresse = 'report.'.$par.'s'; $titre = $par == 'agent' ? __('Agent') : __('Department'); ?>
<?php $duree = function ($h) { return App\Services\StatistiquesAgents::duree($h); }; ?>
<div class="card card-light">
    <div class="card-body">
        <form method="get" action="{{ route($adresse) }}" class="form-row align-items-end">
            <div class="col-md-3 col-sm-6 form-group"><label for="debut">{{ __('From') }}</label><input type="date" class="form-control" id="debut" name="debut" value="{{ $debut }}"></div>
            <div class="col-md-3 col-sm-6 form-group"><label for="fin">{{ __('To') }}</label><input type="date" class="form-control" id="fin" name="fin" value="{{ $fin }}"></div>
            @if($par == 'agent')
            <div class="col-md-3 col-sm-6 form-group"><label for="departement">{{ __('Department') }}</label>
                <select class="form-control" id="departement" name="departement">
                    <option value="">{{ __('All') }}</option>
                    @foreach($departements as $id => $nom)
                    <option value="{{ $id }}" @if($id == $departement) selected @endif>{{ $nom }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-md-3 col-sm-6 form-group">
                <button type="submit" class="btn btn-primary">{{ __('Show') }}</button>
                <button type="submit" class="btn btn-default" name="export" value="csv"><i class="fas fa-download"></i> CSV</button>
            </div>
        </form>
        @foreach($periodes as $nom => $p)
        <a class="btn btn-sm {{ $p == [$debut, $fin] ? 'btn-secondary' : 'btn-default' }}" href="{{ route($adresse, ['debut' => $p[0], 'fin' => $p[1], 'departement' => $departement]) }}">{{ $nom }}</a>
        @endforeach
    </div>
</div>
<div class="row">
    @foreach([[__('Tickets handled'), $total['traites']], [__('Average resolution time'), $duree($total['moyenne'])], [__('First reply (average)'), $duree($total['premiere'])], [__('Closed before the due date'), $total['respect'] === null ? '–' : $total['respect'].' %']] as $c)
    <div class="col-md-3 col-6"><div class="card"><div class="card-body p-3"><small class="text-muted">{{ $c[0] }}</small><div class="h4 mb-0">{{ $c[1] }}</div></div></div></div>
    @endforeach
</div>
<div class="card card-light">
    <div class="card-header"><h3 class="card-title">{{ __('Activity from :from to :to', ['from' => date('d/m/Y', strtotime($debut)), 'to' => date('d/m/Y', strtotime($fin))]) }}</h3></div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-sm table-striped mb-0 stats-agents">
            <thead><tr><th>{{ $titre }}</th><th class="text-right">{{ __('Handled') }}</th><th class="text-right">{{ __('Average time') }}</th><th class="text-right">{{ __('Median time') }}</th><th class="text-right">{{ __('1st reply') }}</th><th class="text-right">{{ __('On time') }}</th><th class="text-right">{{ __('Reopened') }}</th><th class="text-right">{{ __('Received') }}</th><th class="text-right">{{ __('Replies sent') }}</th><th class="text-right border-left">{{ __('In progress') }}</th><th class="text-right">{{ __('Overdue') }}</th>@if($par == 'departement')<th class="text-right">{{ __('No agent') }}</th>@endif</tr></thead>
            <tbody>
                @foreach($agents + ($seul && count($agents) < 2 ? [] : ['total' => $total + ['nom' => __('Total'), 'inactif' => false]]) as $cle => $l)
                <tr class="{{ $cle === 'total' ? 'font-weight-bold' : '' }}">
                    <td>{{ $l['nom'] }} @if($l['inactif'])<span class="badge badge-secondary">{{ __('Inactive') }}</span>@endif</td>
                    <td class="text-right">{{ $l['traites'] }}</td>
                    <td class="text-right">{{ $duree($l['moyenne']) }}</td>
                    <td class="text-right">{{ $duree($l['mediane']) }}</td>
                    <td class="text-right">{{ $duree($l['premiere']) }}</td>
                    <td class="text-right">{{ $l['respect'] === null ? '–' : $l['respect'].' %' }}</td>
                    <td class="text-right">{{ $l['rouverts'] }}</td>
                    <td class="text-right">{{ $l['recus'] }}</td>
                    <td class="text-right">{{ $l['reponses'] }}</td>
                    <td class="text-right border-left">{{ $l['en_cours'] }}</td>
                    <td class="text-right {{ $l['en_retard'] ? 'text-danger' : '' }}">{{ $l['en_retard'] }}</td>
                    @if($par == 'departement')
                    <td class="text-right {{ $l['sans_agent'] ? 'text-danger' : '' }}">{{ $l['sans_agent'] }}</td>
                    @endif
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer text-muted small">
        {{ $par == 'agent' ? __('Handled: tickets closed during the period, counted for the assigned agent or, failing that, for the one who closed them.') : __('Handled: tickets closed during the period, counted in their current department.') }} {{ __('Times are real time, nights and weekends included; the median time is less sensitive to tickets left open for a long time.') }} {{ $par == 'agent' ? __('"In progress" and "Overdue" show the current situation.') : __('"In progress", "Overdue" and "No agent" (neither agent nor team) show the current situation.') }} {{ __('Deleted or merged tickets are excluded.') }}
    </div>
</div>
@if(count($mois) > 1)
<div class="card card-light">
    <div class="card-header"><h3 class="card-title">{{ __('Tickets handled per month') }}</h3></div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-sm table-striped mb-0 stats-agents">
            <thead><tr><th>{{ $titre }}</th>@foreach($mois as $m)<th class="text-right">{{ substr($m, 5).'/'.substr($m, 0, 4) }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach($agents as $l)
                @if($l['traites'])
                <tr><td>{{ $l['nom'] }}</td>@foreach($mois as $m)<td class="text-right">{{ $l['mois'][$m] ?? '–' }}</td>@endforeach</tr>
                @endif
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@stop
