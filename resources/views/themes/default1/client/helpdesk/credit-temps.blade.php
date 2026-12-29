@extends('themes.default1.client.layout.client')

@section('title')
{{ __('Time credit') }} -
@stop
@section('myticket')
class="nav-item active"
@stop
@section('breadcrumb')
    <ol class="breadcrumb float-sm-right ">
        <li class="breadcrumb-item"> <i class="fas fa-home"> </i> {!! Lang::get('lang.you_are_here') !!} : &nbsp;</li>
        <li><a href="{{ url('mytickets') }}">{!! Lang::get('lang.my_tickets') !!}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('client.credit') }}">&nbsp;{{ __('Time credit') }}</a></li>
    </ol>
@stop
@section('content')
<div id="content" class="site-content col-md-12">
    <h2 class="h4">{{ $credit->name }}</h2>
    <p class="mb-1 text-muted">{{ __('Remaining credit') }}</p>
    <p class="h3 text-{{ App\Services\TempsPasse::couleur($credit->solde) }}" id="credit-solde">{{ App\Services\TempsPasse::duree($credit->solde) }}</p>
    @if($credit->solde <= 0)
    <p>{{ __('Your time credit is used up. Contact us to top it up.') }}</p>
    @endif

    <h3 class="h5 mt-4">{{ __('Time used') }}</h3>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Request') }}</th><th class="text-right">{{ __('Duration') }}</th>@if($commentaires)<th>{{ __('Work done') }}</th>@endif</tr></thead>
            <tbody>
                @forelse($lignes as $l)
                <?php $a_moi = $l->demandeur && $l->demandeur == $moi->id; ?>
                <tr>
                    <td class="text-nowrap">{{ date('d/m/Y', strtotime($l->jour)) }}</td>
                    <td>@if($a_moi)<a href="{{ App\Services\LienTicket::url($l->ticket) }}">#{{ $l->ticket_numero }}</a>@elseif($responsable)#{{ $l->ticket_numero }}@else<span class="text-muted">{{ __('Another request from your organization') }}</span>@endif</td>
                    <td class="text-right text-nowrap">{{ App\Services\TempsPasse::duree($l->minutes) }}</td>
                    @if($commentaires)<td style="overflow-wrap: anywhere;">{{ $a_moi || $responsable ? $l->commentaire : '' }}</td>@endif
                </tr>
                @empty
                <tr><td colspan="4" class="text-muted">{{ __('No time deducted yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {!! $lignes->render() !!}

    <h3 class="h5 mt-4">{{ __('Credits') }}</h3>
    <div class="table-responsive">
        <table class="table table-sm">
            <tbody>
                @foreach($credits as $c)
                <tr>
                    <td class="text-nowrap">{{ date('d/m/Y', strtotime($c->jour)) }}</td>
                    <td class="text-nowrap">{{ $c->minutes > 0 ? '+ ' : '' }}{{ App\Services\TempsPasse::duree($c->minutes) }}</td>
                    @if($commentaires)<td style="overflow-wrap: anywhere;">{{ $c->libelle }}</td>@endif
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@stop
