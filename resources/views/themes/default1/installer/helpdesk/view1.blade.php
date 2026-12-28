@extends('themes.default1.installer.layout.installer')
@section('environment')
done
@stop
@section('license')
active
@stop
@section('content')
    <div id="form-content">
        <center><h1>Licence</h1></center>

        <p>FoveaDesk est distribué gratuitement sous licence Open Software License 3.0, sans garantie. Lisez cette licence avant de continuer. Si vous n’êtes pas d’accord, arrêtez l’installation. Seul le texte anglais fait foi.</p>
        <form action="{{URL::route('postlicence')}}" method="post">
            {{ csrf_field() }}
            <div>
                
                <div id="openModal" class="modalDialog">
                    <div>
                        <a href="#close" title="Fermer" class="close">X</a>
                        <div div class="modal-body">
                            <h1>Open Software License 3.0</h1><p>FoveaDesk est basé sur Faveo Helpdesk Community. Copyright Ladybird Web Solution Pvt Ltd et contributeurs.</p>{!! nl2br(e(file_get_contents(base_path('LICENSE')))) !!}</div>
                            <a style="float: right;" href="#" title="Fermer" class="button-primary button button-large button-next">Fermer</a>

                    </div>
                </div>
                <input id="Acceptme" class="input-checkbox" name="acceptme" type="checkbox">
            <label for="Acceptme">J’accepte la <a href="#openModal">licence</a></label>
            </div>
            <br>
            <p class="setup-actions step">
                <input type="submit" id="submitme" class="button-primary button button-large button-next" value="Continuer" name="accept1">
                <a href="{!! route('prerequisites') !!}" class="button button-large button-next" style="float: left">Précédent</a>
            </p>
            <br>
        </form>
        </div>
    <script>
        window.onload = function() {
            if(!window.location.hash) {
                window.location = window.location + '#loaded';
                window.location.reload();
            }
        }
        var second = document.getElementById('Acceptme').checked = false;
        var first = document.getElementById('submitme').disabled = true;
        var checkme = document.getElementById('Acceptme');
        var submiter = document.getElementById('submitme');

        checkme.onchange = function() {
            submiter.disabled = !this.checked;
            if (submiter.disabled) {
                //    alert("Click to enable the button");
            };
        };
    </script>
    

@stop