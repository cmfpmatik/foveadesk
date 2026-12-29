@extends('themes.default1.agent.layout.agent')
@section('PageHeader')
<h1>{!! Lang::get('lang.notifications') !!}</h1>
@stop
@section('content')
@if(Session::has('fails'))
<div class="alert alert-danger">{{ Session::get('fails') }}</div>
@endif
<div class="card card-light">
    <div class="card-header">
        <h3 class="card-title">{{ __('All notifications (:total, unread: :unread)', ['total' => $notifications->total(), 'unread' => $non_lues]) }}</h3>
        @if($notifications->total())
        <div class="card-tools">
            @if($non_lues)
            <button type="button" class="btn btn-sm btn-default" id="tout-lire"><i class="fas fa-check"></i> {{ __('Mark all as read') }}</button>
            @endif
            <button type="button" class="btn btn-sm btn-danger" id="tout-supprimer"><i class="fas fa-trash"></i> {{ __('Delete all') }}</button>
        </div>
        @endif
    </div>
    <div class="card-body p-0">
        <ul class="list-group list-group-flush" id="liste-notifications">
            @forelse($notifications as $ligne)
            <?php
            $type = optional($ligne->notification)->type;
            $inscription = optional($type)->type == 'registration';
            $ticket = $inscription ? null : optional($ligne->notification)->model;
            $adresse = $inscription ? route('user.show', $ligne->notification->model_id) : ($ticket ? route('ticket.thread', $ticket->id) : null);
            $texte = $type ? __($type->message) : __('Notification');
            ?>
            <li class="list-group-item d-flex align-items-center" id="notification-{{ $ligne->notification_id }}">
                <i class="{{ $inscription ? 'fas fa-user' : 'fas fa-envelope' }} text-muted mr-3"></i>
                <div class="flex-fill">
                    @if($adresse)
                    <a href="{{ $adresse }}" class="lien-notification {{ $ligne->is_read ? 'text-muted' : 'font-weight-bold' }}" data-id="{{ $ligne->notification_id }}">{{ $texte }}@if($ticket) : {{ $ticket->ticket_number }}@endif</a>
                    @else
                    <span class="text-muted">{{ $texte }} ({{ __('ticket deleted') }})</span>
                    @endif
                    <br><small class="text-muted">{{ UTC::usertimezone($ligne->created_at) }}</small>
                </div>
                @if(!$ligne->is_read)<span class="badge badge-info mr-3">{{ __('Unread') }}</span>@endif
                <button type="button" class="btn btn-sm btn-default supprimer-notification" data-id="{{ $ligne->notification_id }}" title="{{ __('Delete') }}"><i class="fas fa-trash"></i></button>
            </li>
            @empty
            <li class="list-group-item">{!! Lang::get('lang.no_notification_available') !!}</li>
            @endforelse
        </ul>
    </div>
    @if($notifications->hasPages())
    <div class="card-footer">{!! $notifications->links('pagination::bootstrap-4') !!}</div>
    @endif
</div>
<script>
    $(document).ready(function () {
        function envoyer(adresse, suite) {
            $.ajax({type: "POST", url: adresse, data: {_token: "{{ csrf_token() }}"}, success: suite, error: function () { alert(@js(__('The action failed. Reload the page and try again.'))); }});
        }
        $('.supprimer-notification').click(function () {
            var id = $(this).data('id');
            envoyer("{{ url('notification-delete') }}/" + id, function () {
                $('#notification-' + id).remove();
            });
        });
        $('.lien-notification').click(function (e) {
            if (e.ctrlKey || e.metaKey || e.shiftKey) {
                return;
            }
            e.preventDefault();
            var cible = this.href;
            $.ajax({type: "POST", url: "{{ url('mark-read') }}/" + $(this).data('id'), data: {_token: "{{ csrf_token() }}"}, complete: function () {
                window.location = cible;
            }});
        });
        $('#tout-supprimer').click(function () {
            if (confirm(@js(__('Delete all your notifications? This cannot be undone. Tickets are not affected.')))) {
                envoyer("{{ route('notification.delete.mine') }}", function () {
                    window.location = "{{ route('notification.list') }}";
                });
            }
        });
        $('#tout-lire').click(function () {
            envoyer("{{ url('mark-all-read/'.Auth::user()->id) }}", function () {
                location.reload();
            });
        });
    });
</script>
@stop
