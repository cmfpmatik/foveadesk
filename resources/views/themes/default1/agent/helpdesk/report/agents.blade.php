@extends('themes.default1.agent.layout.agent')
@section('sidebar')
<li class="nav-header">{!! Lang::get('lang.Report') !!}</li>
<li class="nav-item">
    <a href="{{ route('report.index') }}" class="nav-link"><i class="fas fa-chart-area"></i> <p>{!! Lang::get('lang.help_topic') !!}</p></a>
</li>
<li class="nav-item">
    <a href="{{ route('report.agents') }}" class="nav-link {{ $par == 'agent' ? 'active' : '' }}"><i class="fas fa-user-clock"></i> <p>Statistiques par agent</p></a>
</li>
<li class="nav-item">
    <a href="{{ route('report.departements') }}" class="nav-link {{ $par == 'departement' ? 'active' : '' }}"><i class="fas fa-building"></i> <p>Statistiques par département</p></a>
</li>
@stop
@section('Report')
class="nav-link active"
@stop
@section('PageHeader')
<h1>Statistiques par {{ $par == 'agent' ? 'agent' : 'département' }}</h1>
@stop
@section('content')
<style>.stats-agents td { white-space: nowrap; } .stats-agents th { vertical-align: bottom; } .stats-agents td, .stats-agents th { padding: .5rem; }</style>
<?php $adresse = 'report.'.$par.'s'; $titre = $par == 'agent' ? 'Agent' : 'Département'; ?>
<?php $duree = function ($h) { return App\Services\StatistiquesAgents::duree($h); }; ?>
<div class="card card-light">
    <div class="card-body">
        <form method="get" action="{{ route($adresse) }}" class="form-row align-items-end">
            <div class="col-md-3 col-sm-6 form-group"><label for="debut">Du</label><input type="date" class="form-control" id="debut" name="debut" value="{{ $debut }}"></div>
            <div class="col-md-3 col-sm-6 form-group"><label for="fin">Au</label><input type="date" class="form-control" id="fin" name="fin" value="{{ $fin }}"></div>
            @if($par == 'agent')
            <div class="col-md-3 col-sm-6 form-group"><label for="departement">Département</label>
                <select class="form-control" id="departement" name="departement">
                    <option value="">Tous</option>
                    @foreach($departements as $id => $nom)
                    <option value="{{ $id }}" @if($id == $departement) selected @endif>{{ $nom }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-md-3 col-sm-6 form-group">
                <button type="submit" class="btn btn-primary">Afficher</button>
                <button type="submit" class="btn btn-default" name="export" value="csv"><i class="fas fa-download"></i> CSV</button>
            </div>
        </form>
        @foreach($periodes as $nom => $p)
        <a class="btn btn-sm {{ $p == [$debut, $fin] ? 'btn-secondary' : 'btn-default' }}" href="{{ route($adresse, ['debut' => $p[0], 'fin' => $p[1], 'departement' => $departement]) }}">{{ $nom }}</a>
        @endforeach
    </div>
</div>
<div class="row">
    @foreach([['Tickets traités', $total['traites']], ['Délai moyen de résolution', $duree($total['moyenne'])], ['Première réponse (moyenne)', $duree($total['premiere'])], ['Fermés avant l\'échéance', $total['respect'] === null ? '–' : $total['respect'].' %']] as $c)
    <div class="col-md-3 col-6"><div class="card"><div class="card-body p-3"><small class="text-muted">{{ $c[0] }}</small><div class="h4 mb-0">{{ $c[1] }}</div></div></div></div>
    @endforeach
</div>
<div class="card card-light">
    <div class="card-header"><h3 class="card-title">Activité du {{ date('d/m/Y', strtotime($debut)) }} au {{ date('d/m/Y', strtotime($fin)) }}</h3></div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-sm table-striped mb-0 stats-agents">
            <thead><tr><th>{{ $titre }}</th><th class="text-right">Traités</th><th class="text-right">Délai moyen</th><th class="text-right">Délai médian</th><th class="text-right">1re réponse</th><th class="text-right">Avant l'échéance</th><th class="text-right">Rouverts</th><th class="text-right">Reçus</th><th class="text-right">Réponses envoyées</th><th class="text-right border-left">En cours</th><th class="text-right">En retard</th>@if($par == 'departement')<th class="text-right">Sans agent</th>@endif</tr></thead>
            <tbody>
                @foreach($agents + ($seul && count($agents) < 2 ? [] : ['total' => $total + ['nom' => 'Total', 'inactif' => false]]) as $cle => $l)
                <tr class="{{ $cle === 'total' ? 'font-weight-bold' : '' }}">
                    <td>{{ $l['nom'] }} @if($l['inactif'])<span class="badge badge-secondary">Inactif</span>@endif</td>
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
        Traités : tickets fermés sur la période, {{ $par == 'agent' ? "comptés pour l'agent affecté ou, à défaut, pour celui qui les a fermés" : 'comptés dans leur département actuel' }}. Les délais sont en temps réel, nuits et week-ends compris ; le délai médian est moins sensible aux tickets restés longtemps ouverts. {{ $par == 'agent' ? '« En cours » et « En retard »' : '« En cours », « En retard » et « Sans agent » (ni agent ni équipe)' }} montrent la situation actuelle. Tickets supprimés ou fusionnés exclus.
    </div>
</div>
@if(count($mois) > 1)
<div class="card card-light">
    <div class="card-header"><h3 class="card-title">Tickets traités par mois</h3></div>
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
