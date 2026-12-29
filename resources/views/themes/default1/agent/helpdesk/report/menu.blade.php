<li class="nav-header">{!! Lang::get('lang.Report') !!}</li>
@foreach([
    ['report.index', 'fa-chart-area', Lang::get('lang.help_topic')],
    ['report.agents', 'fa-user-clock', 'Statistiques par agent'],
    ['report.departements', 'fa-building', 'Statistiques par département'],
    ['report.temps', 'fa-stopwatch', 'Temps passé'],
] as $entree)
<li class="nav-item">
    <a href="{{ route($entree[0]) }}" class="nav-link {{ Route::is($entree[0]) ? 'active' : '' }}"><i class="fas {{ $entree[1] }}"></i> <p>{{ $entree[2] }}</p></a>
</li>
@endforeach
