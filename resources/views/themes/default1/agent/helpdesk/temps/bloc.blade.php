{{-- Temps passé sur un ticket ; renvoyé seul après chaque enregistrement. --}}
<?php
$tp_lignes = App\Services\TempsPasse::lignes()->where('temps_passes.ticket_id', $tickets->id)->get();
$tp_org = App\Services\TempsPasse::organisation($tickets->user_id);
$tp_solde = App\Services\TempsPasse::solde($tp_org);
$tp_jour = now('Europe/Paris')->format('Y-m-d');
?>
<div class="card-header">
    <h3 class="card-title"><i class="fas fa-stopwatch"></i> Temps passé : <b>{{ App\Services\TempsPasse::duree($tp_lignes->sum('minutes')) }}</b></h3>
    @if($tp_solde !== null)
    <div class="card-tools">
        <a href="{{ route('temps.client', $tp_org) }}" class="badge badge-{{ App\Services\TempsPasse::couleur($tp_solde) }}" style="font-size: 90%;">Crédit restant : {{ App\Services\TempsPasse::duree($tp_solde) }}</a>
    </div>
    @endif
</div>
<div class="card-body">
    <div class="alert alert-danger temps-erreur" style="display: none;"></div>
    <form class="temps-form" action="{{ route('temps.enregistrer', $tickets->id) }}" data-aujourdhui="{{ $tp_jour }}">
        <input type="hidden" name="_token" value="{{ csrf_token() }}">
        <input type="hidden" name="ligne" value="">
        <div class="form-row align-items-end">
            <div class="col-md-2 col-6 form-group"><label for="temps-heures">Heures</label><input type="number" class="form-control" id="temps-heures" name="heures" min="0" max="24" placeholder="0"></div>
            <div class="col-md-2 col-6 form-group"><label for="temps-minutes">Minutes</label><input type="number" class="form-control" id="temps-minutes" name="minutes" min="0" max="999" placeholder="0"></div>
            <div class="col-md-3 col-sm-6 form-group"><label for="temps-jour">Date</label><input type="date" class="form-control" id="temps-jour" name="jour" value="{{ $tp_jour }}" max="{{ $tp_jour }}" required></div>
            <div class="col-md-5 col-sm-6 form-group"><label for="temps-type">Décompte</label>
                <select class="form-control" id="temps-type" name="type">
                    @foreach(App\Services\TempsPasse::TYPES as $tp_cle => $tp_nom)
                    <option value="{{ $tp_cle }}" @if($tp_cle == ($tp_solde === null ? 'facturer' : 'credit')) selected @endif @if($tp_cle == 'credit' && !$tp_org) disabled @endif>{{ $tp_nom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-8 form-group"><label for="temps-commentaire">Travail réalisé</label><input type="text" class="form-control" id="temps-commentaire" name="commentaire" maxlength="500" autocomplete="off"></div>
            <div class="col-md-4 form-group">
                <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> <span class="temps-libelle">Ajouter</span></button>
                <button type="button" class="btn btn-default temps-annuler" style="display: none;">Annuler</button>
            </div>
        </div>
    </form>
    @if(count($tp_lignes))
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Date</th><th>Technicien</th><th class="text-right">Durée</th><th>Décompte</th><th>Travail réalisé</th><th></th></tr></thead>
            <tbody>
                @foreach($tp_lignes as $tp)
                <tr>
                    <td class="text-nowrap">{{ date('d/m/Y', strtotime($tp->jour)) }}</td>
                    <td>{{ App\Services\TempsPasse::technicien($tp) }}</td>
                    <td class="text-right text-nowrap">{{ App\Services\TempsPasse::duree($tp->minutes) }}</td>
                    <td>{{ App\Services\TempsPasse::TYPES[$tp->type] ?? $tp->type }}</td>
                    <td style="overflow-wrap: anywhere;">{{ $tp->commentaire }}</td>
                    <td class="text-right text-nowrap">
                        @if(Auth::user()->role == 'admin' || Auth::user()->id == $tp->user_id)
                        <button type="button" class="btn btn-default btn-xs temps-modifier" title="Modifier" aria-label="Modifier cette ligne" data-ligne="{{ $tp->id }}" data-jour="{{ $tp->jour }}" data-heures="{{ intdiv($tp->minutes, 60) }}" data-minutes="{{ $tp->minutes % 60 }}" data-type="{{ $tp->type }}" data-commentaire="{{ $tp->commentaire }}"><i class="fas fa-edit"></i></button>
                        <button type="button" class="btn btn-default btn-xs temps-supprimer" title="Supprimer" aria-label="Supprimer cette ligne" data-url="{{ route('temps.supprimer', [$tickets->id, $tp->id]) }}"><i class="fas fa-trash text-danger"></i></button>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
