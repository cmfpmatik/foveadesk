@extends('themes.default1.installer.layout.installer')
@section('environment')
done
@stop
@section('license')
active
@stop
@section('content')
    <div id="form-content">
        <center><h1>License Agreement</h1></center>

        <p>Please read this software license agreement carefully before downloading or using the software. By clicking on the "accept" button, opening the package, or downloading the product, you are consenting to be bound by this agreement. If you do not agree to all of the terms of this agreement, stop the installation process and exit.</p>
        <form action="{{URL::route('postlicence')}}" method="post">
            {{ csrf_field() }}
            <div>
                
                <div id="openModal" class="modalDialog">
                    <div>
                        <a href="#close" title="Close" class="close">X</a>
                        <div div class="modal-body">
                            <h1>Open Software License 3.0</h1><p>FoveaDesk est basé sur Faveo Helpdesk Community. Copyright Ladybird Web Solution Pvt Ltd et contributeurs.</p>{!! nl2br(e(file_get_contents(base_path('LICENSE')))) !!}</div>
                            <a style="float: right;" href="#" title="Close" class="button-primary button button-large button-next">Close</a>
                        </p>

                    </div>
                </div>
                <input id="Acceptme" class="input-checkbox" name="acceptme" type="checkbox">
            <label for="Acceptme">I accept the <a href="#openModal">License Agreement</a></label>
            </div>
            <br>
            <p class="setup-actions step">
                <input type="submit" id="submitme" class="button-primary button button-large button-next" value="Continue" name="accept1">
                <a href="{!! route('prerequisites') !!}" class="button button-large button-next" style="float: left">Previous</a>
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