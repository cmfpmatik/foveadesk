@extends('themes.default1.agent.layout.agent')
@section('Tickets')
class="nav-link active"
@stop
@section('ticket')
class="active"
@stop
@section('ticket-audio')
class="nav-link active"
@stop
@section('PageHeader')
<h1>Ticket par audio</h1>
@stop
@section('content')
@if(Session::has('success'))
<div class="alert alert-success">{{ Session::get('success') }}</div>
@endif
@if(Session::has('fails'))
<div class="alert alert-danger">{{ Session::get('fails') }}</div>
@endif
@if(count($errors) > 0)
<div class="alert alert-danger"><ul class="mb-0">@foreach(array_unique($errors->all()) as $erreur)<li>{{ $erreur }}</li>@endforeach</ul></div>
@endif
@if(!$pret)
<div class="alert alert-warning">Aucune clé {{ implode(' ni ', $manque) }} n'est enregistrée : un administrateur doit l'ajouter dans Administration > Ticket > Assistance IA.</div>
@endif

<div class="card card-light" id="audio">
    <div class="card-header"><h3 class="card-title">1. Enregistrement</h3></div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-3">
                <h5>Dicter un compte rendu</h5>
                <p class="text-muted">Dites le nom du client, le problème, ce que vous avez fait, le résultat et le temps passé.</p>
                <button type="button" class="btn btn-primary" id="audio-dicter" @if(!$pret) disabled @endif><i class="fas fa-microphone"></i> <span>Commencer la dictée</span></button>
                <span id="audio-chrono" class="ml-2" role="timer"></span>
            </div>
            <div class="col-md-6 mb-3">
                <h5>Déposer un appel enregistré</h5>
                <p class="text-muted">Fichier audio d'une heure au plus (MP3, WAV, M4A, OGG…).</p>
                <input type="file" id="audio-fichier" accept="audio/*,video/mp4,video/webm,.m4a" aria-label="Appel enregistré" @if(!$pret) disabled @endif>
            </div>
        </div>
        <div id="audio-suite" style="display: none;">
            <audio id="audio-lecteur" controls class="w-100 mb-2" style="max-width: 480px;"></audio><br>
            <button type="button" class="btn btn-success" id="audio-analyser"><i class="fas fa-magic"></i> Préparer le ticket</button>
        </div>
        <div id="audio-etat" class="mt-3" role="status"></div>
        <small class="text-muted">Le son est envoyé à {{ $ia_audio }} pour être transcrit{{ $ia_audio == $ia_texte ? '' : ', puis le texte obtenu à '.$ia_texte.' pour préparer le ticket' }}. Il n'est pas conservé sur ce serveur. Évitez de dicter des mots de passe.</small>
    </div>
</div>

<form method="POST" action="{{ route('ticket.audio.creer') }}" id="audio-ticket" autocomplete="off" @if(!old('_token')) style="display: none;" @endif>
    @csrf
    <div class="card card-light">
        <div class="card-header"><h3 class="card-title">2. Relire et créer le ticket</h3></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 form-group">
                    <label for="audio-recherche">Client</label>
                    <input type="hidden" name="client_id" id="audio-client" value="{{ $client['id'] ?? '' }}">
                    <input type="search" class="form-control" id="audio-recherche" placeholder="Nom, e-mail ou société">
                    <div class="list-group" id="audio-clients"></div>
                    <div class="mt-1">Client choisi : <b id="audio-choisi">{{ $client['texte'] ?? 'aucun' }}</b></div>
                    <small class="text-muted">Client absent ? <a href="{{ route('newticket') }}" target="_blank">Créez-le avec le formulaire habituel</a>.</small>
                </div>
                <div class="col-md-6 form-group">
                    <label for="rubrique">{{ Lang::get('lang.help_topic') }}</label>
                    <select class="form-control" name="rubrique" id="rubrique">
                        @foreach($rubriques as $id => $nom)
                        <option value="{{ $id }}" @if($id == old('rubrique', $rubrique)) selected @endif>{{ $nom }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-group"><label for="sujet">Sujet</label><input type="text" class="form-control" name="sujet" id="sujet" maxlength="150" value="{{ old('sujet') }}" required></div>
            <div class="form-group"><label for="probleme">Problème <small class="text-muted">(visible par le client)</small></label><textarea class="form-control" name="probleme" id="probleme" rows="4" required>{{ old('probleme') }}</textarea></div>
            <div class="form-group"><label for="echanges">Déroulé et échanges <small class="text-muted">(note interne)</small></label><textarea class="form-control" name="echanges" id="echanges" rows="6">{{ old('echanges') }}</textarea></div>
            <div class="form-check form-group">
                <input type="checkbox" class="form-check-input" name="resolu" id="resolu" value="1" @if(old('resolu')) checked @endif>
                <label class="form-check-label" for="resolu"><b>Problème résolu</b> : le ticket est créé déjà fermé</label>
            </div>
            <div class="form-group"><label for="solution">Solution <small class="text-muted" id="audio-solution"></small></label><textarea class="form-control" name="solution" id="solution" rows="4">{{ old('solution') }}</textarea></div>
            <div class="form-row">
                <div class="col-md-2 col-6 form-group"><label for="heures">Heures</label><input type="number" class="form-control" name="heures" id="heures" min="0" max="24" value="{{ old('heures') }}"></div>
                <div class="col-md-2 col-6 form-group"><label for="minutes">Minutes</label><input type="number" class="form-control" name="minutes" id="minutes" min="0" max="999" value="{{ old('minutes') }}"></div>
                <div class="col-md-8 form-group"><label for="type">Temps passé</label>
                    <select class="form-control" name="type" id="type">
                        <option value="auto">Automatique : crédit temps si le client en a un, sinon à facturer</option>
                        @foreach(App\Services\TempsPasse::TYPES as $cle => $nom)
                        <option value="{{ $cle }}" @if(old('type') == $cle) selected @endif>{{ $nom }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-check"><input type="checkbox" class="form-check-input" name="affecter" id="affecter" value="1" @if(!old('_token') || old('affecter')) checked @endif><label class="form-check-label" for="affecter">M'affecter le ticket</label></div>
            <div class="form-check"><input type="checkbox" class="form-check-input" name="prevenir" id="prevenir" value="1" @if(old('prevenir')) checked @endif><label class="form-check-label" for="prevenir">Prévenir le client par e-mail</label></div>
            <div class="form-check form-group"><input type="checkbox" class="form-check-input" name="garder" id="garder" value="1" @if(old('garder')) checked @endif><label class="form-check-label" for="garder">Garder la transcription complète dans la note interne</label></div>
            <details><summary>Transcription</summary><textarea class="form-control mt-2" name="transcription" id="transcription" rows="8" aria-label="Transcription">{{ old('transcription') }}</textarea></details>
        </div>
        <div class="card-footer"><button type="submit" class="btn btn-primary" id="audio-creer"><i class="fas fa-check"></i> Créer le ticket</button></div>
    </div>
</form>

<script type="text/javascript">
$(function () {
    var FREQUENCE = 16000, MORCEAU = 180, MAXIMUM = 3600;
    var son = null, mode = 'dictee', enregistreur = null, chrono = null, occupe = false, attente = null, demande = 0;

    function etat(texte, erreur) {
        $('#audio-etat').attr('class', 'mt-3' + (texte ? ' alert alert-' + (erreur ? 'danger' : 'info') : '')).text(texte);
    }
    function motif(xhr) {
        return (xhr.responseJSON && xhr.responseJSON.erreur) || 'La demande a échoué. Votre enregistrement est toujours là : réessayez.';
    }
    function duree(s) {
        s = Math.floor(s);
        return Math.floor(s / 60) + ':' + ('0' + s % 60).slice(-2);
    }
    function charger(blob, origine) {
        var lecteur = $('#audio-lecteur')[0];
        if (lecteur.src) { URL.revokeObjectURL(lecteur.src); }
        son = blob; mode = origine;
        lecteur.src = URL.createObjectURL(blob);
        $('#audio-suite').show();
        etat('');
    }

    $('#audio-dicter').on('click', function () {
        var bouton = $(this);
        if (enregistreur) { enregistreur.stop(); return; }
        if (occupe) { return; }
        if (!navigator.mediaDevices || !window.MediaRecorder) { etat("Ce navigateur ne permet pas d'enregistrer. Déposez un fichier audio à la place.", true); return; }
        bouton.prop('disabled', true);
        navigator.mediaDevices.getUserMedia({audio: true}).then(function (flux) {
            var parties = [], debut = Date.now(), e = new MediaRecorder(flux);
            enregistreur = e;
            e.ondataavailable = function (ev) { if (ev.data.size) { parties.push(ev.data); } };
            e.onstop = function () {
                clearInterval(chrono);
                flux.getTracks().forEach(function (piste) { piste.stop(); });
                enregistreur = null;
                $('#audio-fichier').prop('disabled', false).val('');
                bouton.removeClass('btn-danger').addClass('btn-primary').find('span').text('Recommencer la dictée');
                charger(new Blob(parties, {type: e.mimeType}), 'dictee');
            };
            e.start(1000);
            $('#audio-suite').hide();
            $('#audio-fichier').prop('disabled', true);
            bouton.prop('disabled', false).removeClass('btn-primary').addClass('btn-danger').find('span').text('Arrêter');
            etat('');
            chrono = setInterval(function () {
                var s = (Date.now() - debut) / 1000;
                $('#audio-chrono').text(duree(s));
                if (s >= MAXIMUM && enregistreur) { enregistreur.stop(); }
            }, 500);
        }).catch(function () {
            bouton.prop('disabled', false);
            etat("Le micro n'est pas accessible. Autorisez-le dans le navigateur, puis réessayez.", true);
        });
    });
    $('#audio-fichier').on('change', function () {
        if (this.files[0]) { charger(this.files[0], 'appel'); }
    });
    window.addEventListener('beforeunload', function (e) {
        if (enregistreur || occupe) { e.preventDefault(); e.returnValue = ''; }
    });

    // Tout format lu par le navigateur est ramené en WAV mono 16 kHz, accepté par tous les fournisseurs.
    function decoder(blob) {
        return blob.arrayBuffer().then(function (octets) {
            var contexte = new (window.AudioContext || window.webkitAudioContext)({sampleRate: FREQUENCE});
            return contexte.decodeAudioData(octets).finally(function () { contexte.close(); });
        }).then(function (b) {
            var mono = new Float32Array(b.length);
            for (var c = 0; c < b.numberOfChannels; c++) {
                var voie = b.getChannelData(c);
                for (var i = 0; i < voie.length; i++) { mono[i] += voie[i] / b.numberOfChannels; }
            }
            return mono;
        });
    }
    // Coupe au moment le plus calme des dix dernières secondes, pour ne pas trancher un mot.
    function decouper(mono) {
        var parties = [], debut = 0, pas = FREQUENCE / 5;
        while (mono.length - debut > MORCEAU * FREQUENCE) {
            var fin = debut + MORCEAU * FREQUENCE, coupe = fin, calme = Infinity;
            for (var p = fin - 10 * FREQUENCE; p + pas <= fin; p += pas) {
                var energie = 0;
                for (var i = p; i < p + pas; i++) { energie += mono[i] * mono[i]; }
                if (energie < calme) { calme = energie; coupe = p + pas / 2; }
            }
            parties.push(mono.subarray(debut, coupe));
            debut = coupe;
        }
        parties.push(mono.subarray(debut));
        return parties;
    }
    function wav(m) {
        var v = new DataView(new ArrayBuffer(44 + m.length * 2));
        function mot(o, t) { for (var i = 0; i < t.length; i++) { v.setUint8(o + i, t.charCodeAt(i)); } }
        mot(0, 'RIFF'); v.setUint32(4, 36 + m.length * 2, true); mot(8, 'WAVEfmt '); v.setUint32(16, 16, true);
        v.setUint16(20, 1, true); v.setUint16(22, 1, true); v.setUint32(24, FREQUENCE, true); v.setUint32(28, FREQUENCE * 2, true);
        v.setUint16(32, 2, true); v.setUint16(34, 16, true); mot(36, 'data'); v.setUint32(40, m.length * 2, true);
        for (var i = 0; i < m.length; i++) { var x = Math.max(-1, Math.min(1, m[i])); v.setInt16(44 + i * 2, x * 32767, true); }
        return new Blob([v], {type: 'audio/wav'});
    }
    function verrou(actif) {
        occupe = actif;
        $('#audio-analyser, #audio-dicter, #audio-fichier').prop('disabled', actif);
    }

    $('#audio-analyser').on('click', function () {
        if (!son || occupe) { return; }
        verrou(true);
        etat("Lecture de l'enregistrement…");
        decoder(son).then(function (mono) {
            var secondes = mono.length / FREQUENCE;
            if (secondes < 1) { etat("L'enregistrement est trop court.", true); verrou(false); return; }
            if (secondes > MAXIMUM + 5) { etat("L'enregistrement dépasse une heure.", true); verrou(false); return; }
            transcrire(decouper(mono), 0, [], secondes);
        }, function () {
            etat('Ce fichier ne peut pas être lu par le navigateur. Convertissez-le en MP3 ou en WAV.', true);
            verrou(false);
        });
    });
    function transcrire(parties, n, textes, secondes) {
        if (n == parties.length) { analyser(textes.join('\n').trim(), secondes); return; }
        etat('Transcription en cours' + (parties.length > 1 ? ' : partie ' + (n + 1) + ' sur ' + parties.length : '') + '…');
        $.ajax({
            type: 'POST', url: @json(route('ticket.audio.transcrire')), data: wav(parties[n]), processData: false, contentType: 'audio/wav', dataType: 'json',
            success: function (r) { textes.push(r.texte); transcrire(parties, n + 1, textes, secondes); },
            error: function (xhr) { etat(motif(xhr), true); verrou(false); }
        });
    }
    function analyser(texte, secondes) {
        etat('Rédaction du ticket…');
        $('#transcription').val(texte);
        $.ajax({
            type: 'POST', url: @json(route('ticket.audio.analyser')), data: {_token: $('#audio-ticket [name=_token]').val(), transcription: texte, mode: mode}, dataType: 'json',
            success: function (r) {
                $.each(['sujet', 'probleme', 'echanges', 'solution'], function (i, nom) { $('#' + nom).val(r[nom]); });
                $('#resolu').prop('checked', r.resolu).trigger('change');
                var temps = r.temps || (mode == 'appel' ? Math.ceil(secondes / 60) : 0);
                $('#heures').val(Math.floor(temps / 60) || '');
                $('#minutes').val(temps % 60 || '');
                choisir(r.clients.length == 1 ? r.clients[0] : null);
                proposer(r.clients.length > 1 ? r.clients : []);
                montrer(r.clients.length == 1 ? 'Ticket préparé. Vérifiez le client et relisez chaque champ avant de créer le ticket.' : 'Ticket préparé. Choisissez le client et relisez chaque champ avant de créer le ticket.');
            },
            error: function (xhr) { montrer(motif(xhr), !!texte, true); }
        });
    }
    function montrer(message, afficher, erreur) {
        etat(message, erreur);
        verrou(false);
        if (afficher !== false) {
            $('#audio-ticket').show();
            $('#audio-ticket details').prop('open', !!erreur);
            $('#audio-etat')[0].scrollIntoView({behavior: 'smooth'});
        }
    }

    function choisir(client) {
        $('#audio-client').val(client ? client.id : '');
        $('#audio-choisi').text(client ? client.texte : 'aucun');
    }
    function proposer(clients) {
        $('#audio-clients').empty().append($.map(clients, function (client) {
            return $('<button type="button" class="list-group-item list-group-item-action py-2">').text(client.texte).on('click', function () {
                choisir(client);
                $('#audio-clients').empty();
                $('#audio-recherche').val('');
            });
        }));
    }
    $('#audio-recherche').on('input', function () {
        var texte = $.trim(this.value), numero = ++demande;
        clearTimeout(attente);
        if (texte.length < 2) { proposer([]); return; }
        attente = setTimeout(function () {
            $.getJSON(@json(route('ticket.audio.clients')), {q: texte}).done(function (clients) {
                if (numero == demande && Array.isArray(clients)) { proposer(clients); }
            });
        }, 250);
    }).on('keydown', function (e) {
        if (e.key == 'Enter') { e.preventDefault(); }
    });
    $('#resolu').on('change', function () {
        $('#audio-solution').text(this.checked ? '(visible par le client)' : '(note interne tant que le problème n\'est pas résolu)');
        $('#affecter').prop('disabled', this.checked);
    }).trigger('change');
    $('#audio-ticket').on('submit', function (e) {
        if (!$('#audio-client').val()) {
            e.preventDefault();
            etat('Choisissez le client avant de créer le ticket.', true);
            $('#audio-recherche').trigger('focus');
            return;
        }
        $('#audio-creer').prop('disabled', true);
    });
});
</script>
@stop
