{{-- Relance automatique du client : date prévue et arrêt pour ce ticket. --}}
<?php
$rl_arret = App\Services\SuiviClients::lire('relance_active') === '1' && App\Services\SuiviClients::arretee($tickets->id);
$rl = App\Services\SuiviClients::aVenir($tickets->id)->first();
?>
@if($rl || $rl_arret)
<form method="POST" action="{{ route('relance.ticket', $tickets->id) }}" class="mb-3" id="relance-ticket">
    @csrf
    <i class="fas fa-bell text-muted"></i>
    @if($rl_arret)
    {{ __('Automatic reminders are stopped for this ticket.') }}
    <button type="submit" name="arret" value="0" class="btn btn-default btn-xs">{{ __('Resume') }}</button>
    @else
    {{ __($rl->etape == 1 ? 'Without a reply, the customer will be reminded from :date.' : 'Without a reply, closing will be proposed to the customer from :date.', ['date' => $rl->prevue->max(now())->format('d/m/Y')]) }}
    <button type="submit" name="arret" value="1" class="btn btn-default btn-xs">{{ __('Do not remind') }}</button>
    @endif
</form>
@endif
