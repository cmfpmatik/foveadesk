@extends('themes.default1.installer.layout.installer2')
@section('license')
active
@stop
@section('content')
    <div id="no-js">
    <noscript>
        <!-- <meta http-equiv="refresh" content="0;url=step1"> -->
       
        <div class="woocommerce-message woocommerce-tracker" >
                <center id="fail" style="font-size: 1.3em">JavaScript est désactivé</center>
                <p style="font-size:1.0em">FoveaDesk ne fonctionne pas correctement sans JavaScript, et l’installation pourrait échouer. Activez JavaScript dans votre navigateur, puis rechargez la page.</p>
                 <p class="wc-setup-actions step">
            JavaScript est activé ?&nbsp;
                <a href="{!! $url !!}">Recharger la page</a>
            </p>
        </div>
    </noscript>
    </div>
   
@stop