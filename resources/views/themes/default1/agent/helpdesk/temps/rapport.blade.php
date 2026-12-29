@extends('themes.default1.agent.layout.agent')
@section('sidebar')
@include('themes.default1.agent.helpdesk.report.menu')
@stop
@section('Report')
class="nav-link active"
@stop
@section('PageHeader')
<h1>Temps passé</h1>
@stop
@section('content')
<?php $duree = function ($m) { return $m ? App\Services\TempsPasse::duree($m) : '–'; }; ?>
@if(Session::has('fails'))
<div class="alert alert-danger">{{ Session::get('fails') }}</div>
@endif
<div class="card card-light">
    <div class="card-body">
        <form method="get" action="{{ route('report.temps') }}" class="form-row align-items-end">
            <div class="col-md-3 col-sm-6 form-group"><label for="debut">Du</label><input type="date" class="form-control" id="debut" name="debut" value="{{ $debut }}"></div>
            <div class="col-md-3 col-sm-6 form-group"><label for="fin">Au</label><input type="date" class="form-control" id="fin" name="fin" value="{{ $fin }}"></div>
            <div class="col-md-4 form-group">
                <button type="submit" class="btn btn-primary">Afficher</button>
                <button type="submit" class="btn btn-default" name="export" value="csv"><i class="fas fa-download"></i> CSV détaillé</button>
            </div>
        </form>
        @foreach($periodes as $nom => $p)
        <a class="btn btn-sm {{ $p == [$debut, $fin] ? 'btn-secondary' : 'btn-default' }}" href="{{ route('report.temps', ['debut' => $p[0], 'fin' => $p[1]]) }}">{{ $nom }}</a>
        @endforeach
    </div>
</div>
<div class="row">
    @foreach([['Temps total', $duree($total['total'])], ['Décompté des crédits', $duree($total['credit'])], ['À facturer', $duree($total['facturer'])], ['Inclus ou offert', $duree($total['inclus'])]] as $c)
    <div class="col-md-3 col-6"><div class="card"><div class="card-body p-3"><small class="text-muted">{{ $c[0] }}</small><div class="h4 mb-0">{{ $c[1] }}</div></div></div></div>
    @endforeach
</div>
@foreach([['Par client', 'Client', $clients, true], ['Par technicien', 'Technicien', $techniciens, false]] as [$titre, $colonne, $groupes, $parClient])
<div class="card card-light">
    <div class="card-header"><h3 class="card-title">{{ $titre }}</h3></div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-sm table-striped mb-0">
            <thead><tr><th>{{ $colonne }}</th><th class="text-right">Tickets</th><th class="text-right">Crédit temps</th><th class="text-right">À facturer</th><th class="text-right">Inclus</th><th class="text-right">Total</th><th class="text-right">Moyenne par ticket</th></tr></thead>
            <tbody>
                @forelse($groupes as $id => $l)
                <tr>
                    <td>@if($parClient && $id && $l['nom'] != 'Client supprimé')<a href="{{ route('temps.client', $id) }}">{{ $l['nom'] }}</a>@else{{ $l['nom'] }}@endif</td>
                    <td class="text-right">{{ count($l['tickets']) }}</td>
                    <td class="text-right">{{ $duree($l['credit']) }}</td>
                    <td class="text-right">{{ $duree($l['facturer']) }}</td>
                    <td class="text-right">{{ $duree($l['inclus']) }}</td>
                    <td class="text-right font-weight-bold">{{ $duree($l['total']) }}</td>
                    <td class="text-right">{{ $duree((int) round($l['total'] / count($l['tickets']))) }}</td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-muted">Aucun temps saisi sur cette période.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endforeach
<div class="card card-light">
    <div class="card-header"><h3 class="card-title">Crédits temps des clients, aujourd'hui</h3></div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0">
            <tbody>
                @forelse($soldes as $id => $solde)
                @if(isset($noms[$id]))
                <tr><td><a href="{{ route('temps.client', $id) }}">{{ $noms[$id] }}</a></td><td class="text-right"><span class="badge badge-{{ App\Services\TempsPasse::couleur($solde) }}">{{ App\Services\TempsPasse::duree($solde) }}</span></td></tr>
                @endif
                @empty
                <tr><td class="text-muted">Aucun crédit enregistré. Un administrateur l'ajoute depuis la fiche de l'organisation.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="card card-light">
    <div class="card-header"><h3 class="card-title">Tickets fermés sans temps saisi : {{ $nombreOublis }}</h3></div>
    @if($nombreOublis)
    <div class="card-body">
        <details>
            <summary>Voir les tickets{{ $nombreOublis > count($oublis) ? ' (les '.count($oublis).' plus récents)' : '' }}</summary>
            <div class="mt-2">@foreach($oublis as $t)<a href="{{ route('ticket.thread', $t->id) }}" class="mr-3 text-nowrap d-inline-block">#{{ $t->ticket_number }}</a>@endforeach</div>
        </details>
    </div>
    @endif
</div>
@stop
