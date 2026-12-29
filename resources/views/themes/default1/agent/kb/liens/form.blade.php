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
@if($errors->any())
<div class="alert alert-danger">
    @foreach($errors->all() as $erreur)
    <div>{{ $erreur }}</div>
    @endforeach
</div>
@endif
<form method="POST" action="{{ $lien->exists ? route('liens-utiles.update', $lien->id) : route('liens-utiles.store') }}">
    @csrf
    @if($lien->exists)
    @method('PUT')
    @endif
    <div class="card card-light">
        <div class="card-header">
            <h3 class="card-title">{{ Lang::get($lien->exists ? 'lang.lien_modifier' : 'lang.lien_ajouter') }}</h3>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-sm-6 form-group">
                    <label for="nom">{{ Lang::get('lang.name') }} <span class="text-red">*</span></label>
                    <input type="text" class="form-control" id="nom" name="nom" maxlength="150" required value="{{ old('nom', $lien->nom) }}">
                </div>
                <div class="col-sm-6 form-group">
                    <label for="rubrique">{{ Lang::get('lang.lien_rubrique') }} <span class="text-red">*</span></label>
                    <input type="text" class="form-control" id="rubrique" name="rubrique" maxlength="100" required list="rubriques" autocomplete="off" value="{{ old('rubrique', $lien->rubrique) }}">
                    <datalist id="rubriques">
                        @foreach($rubriques as $rubrique)
                        <option value="{{ $rubrique }}"></option>
                        @endforeach
                    </datalist>
                    <small class="text-muted">{{ Lang::get('lang.lien_rubrique_aide') }}</small>
                </div>
                <div class="col-sm-12 form-group">
                    <label for="url">{{ Lang::get('lang.lien_adresse') }} <span class="text-red">*</span></label>
                    <input type="text" class="form-control" id="url" name="url" maxlength="1000" required placeholder="https://" value="{{ old('url', $lien->url) }}">
                    <small class="text-muted">{{ __('The site icon is added automatically.') }}</small>
                </div>
                <div class="col-sm-12 form-group">
                    <label for="description">{{ Lang::get('lang.description') }}</label>
                    <input type="text" class="form-control" id="description" name="description" maxlength="500" value="{{ old('description', $lien->description) }}">
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">{{ Lang::get('lang.save') }}</button>
            <a href="{{ route('liens-utiles.index') }}" class="btn btn-default">{{ Lang::get('lang.cancel') }}</a>
        </div>
    </div>
</form>
@stop
