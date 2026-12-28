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
<p>
    <a href="{{ route('liens-utiles.create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> {{ Lang::get('lang.lien_ajouter') }}</a>
</p>
@foreach($rubriques as $rubrique)
<div class="card card-light">
    <div class="card-header">
        <h3 class="card-title">{{ $rubrique }}</h3>
        <div class="card-tools">
            <a href="{{ route('liens-utiles.create', ['rubrique' => $rubrique]) }}" class="btn btn-tool" title="{{ Lang::get('lang.lien_ajouter') }}" aria-label="{{ Lang::get('lang.lien_ajouter') }} : {{ $rubrique }}"><i class="fas fa-plus"></i></a>
        </div>
    </div>
    <div class="card-body p-0">
        <ul class="list-group list-group-flush">
            @forelse($liens->get($rubrique, []) as $lien)
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <div style="min-width: 0; overflow-wrap: anywhere;">
                    <a href="{{ $lien->url }}" target="_blank" rel="noopener noreferrer"><b>{{ $lien->nom }}</b> <i class="fas fa-external-link-alt fa-xs"></i></a>
                    @if($lien->description)
                    <div>{{ $lien->description }}</div>
                    @endif
                    <small class="text-muted">{{ \Illuminate\Support\Str::limit($lien->url, 90) }}</small>
                </div>
                <div class="text-nowrap ml-3">
                    <a href="{{ route('liens-utiles.edit', $lien->id) }}" class="btn btn-default btn-sm" title="{{ Lang::get('lang.edit') }}" aria-label="{{ Lang::get('lang.edit') }} : {{ $lien->nom }}"><i class="fas fa-edit"></i></a>
                    <form method="POST" action="{{ route('liens-utiles.destroy', $lien->id) }}" class="d-inline" onsubmit="return confirm(this.dataset.question)" data-question="{{ Lang::get('lang.lien_confirmer', ['nom' => $lien->nom]) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-default btn-sm" title="{{ Lang::get('lang.delete') }}" aria-label="{{ Lang::get('lang.delete') }} : {{ $lien->nom }}"><i class="fas fa-trash text-danger"></i></button>
                    </form>
                </div>
            </li>
            @empty
            <li class="list-group-item text-muted">{{ Lang::get('lang.liens_aucun') }}</li>
            @endforelse
        </ul>
    </div>
</div>
@endforeach
@stop
