@extends('themes.default1.installer.layout.installer')

@section('license')
done
@stop

@section('environment')
done
@stop

@section('database')
active
@stop

@section('content') 

<h1 style="text-align: center;">Base de données</h1>
Cette page vérifie la connexion à la base, puis crée les tables. Ne la fermez pas pendant l’opération.<br/>
<?php
/**
 * FoveaDesk Probe
 *
 * Copyright (c) 2014 Ladybird Web Solution.
 *
 */
// -- Please provide valid database connection parameters ------------------------------
$default = Session::get('default');
$host = Session::get('host');
$username = Session::get('username');
$password = Session::get('password');
$databasename = Session::get('databasename');
$dummy_install = Session::get('dummy_data_installation');
$port = Session::get('port');
define('DB_HOST', $host); // Address of your MySQL server (usually localhost)
define('DB_USER', $username); // Username that is used to connect to the server
define('DB_PASS', $password); // User's password
define('DB_NAME', $databasename); // Name of the database you are connecting to
define('DB_PORT', $port); // Name of the database you are connecting to
$libelles = ['Ok' => 'OK', 'Warning' => 'Attention', 'Error' => 'Erreur'];
define('STATUS_OK', 'Ok');
define('STATUS_WARNING', 'Warning');
define('STATUS_ERROR', 'Error');

class TestResult {

    var $message;
    var $status;

    function __construct($message, $status = STATUS_OK) {
        $this->message = $message;
        $this->status = $status;
    }

}

// TestResult
if (DB_HOST && DB_USER && DB_NAME) {
    ?>
    <?php
    $mysqli_ok = true;
    $results = [];
    // error_reporting(E_ERROR | E_WARNING | E_PARSE | E_NOTICE);
    error_reporting(0);
try {
    if ($default == 'mysql') {
        if(DB_PORT != '' && is_numeric(DB_PORT)) {
            $connection = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        } else {
            $connection = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        }
        if ($connection) {
            $results[] = new TestResult('Connecté à la base : ' . e(DB_USER . '@' . DB_HOST . (DB_PORT != '' ? ':' . DB_PORT : '')), STATUS_OK);
            if (mysqli_select_db($connection, DB_NAME)) {
                $results[] = new TestResult('Base « ' . e(DB_NAME) . ' » trouvée', STATUS_OK);
                $mysqli_version = mysqli_get_server_info($connection);
                if (version_compare($mysqli_version, '8') >= 0) {
                    $results[] = new TestResult('Version de MySQL : ' . $mysqli_version, STATUS_OK);
                    // $have_inno = check_have_inno($connection);
                    $sql = "SHOW TABLES FROM " . DB_NAME;
                    $res = mysqli_query($connection, $sql);
                    if (mysqli_fetch_array($res) === null) {
                        $results[] = new TestResult('La base est vide');
                        $mysqli_ok = true;
                    } else {
                        $results[] = new TestResult('L’installation demande une base vide, mais celle-ci contient déjà des tables.', STATUS_ERROR);
                        $mysqli_ok = false;
                    }
                } else {
                    $results[] = new TestResult('Version de MySQL : ' . $mysqli_version . '. Il faut MySQL 8 ou plus récent.', STATUS_ERROR);
                    $mysqli_ok = false;
                } // if
            } else {
                $results[] = new TestResult('Base introuvable. ' . e(mysqli_connect_error()), STATUS_ERROR);
                $mysqli_ok = false;
            } // if
        } else {
            $results[] = new TestResult('Connexion à la base impossible. ' . e(mysqli_connect_error()), STATUS_ERROR);
            $mysqli_ok = false;
        } // if
    }
}catch (\Exception $exception) {
    $results[] = new TestResult('Connexion à la base impossible. ' . e($exception->getMessage()), STATUS_ERROR);
    $mysqli_ok = false;
}

    // elseif($default == 'pgsql') {
    //     if ($connection2 = pg_connect("'host='.DB_HOST.' port='.DB_PORT.' dbname='.DB_NAME.' user='.DB_USER.' password='.DB_PASS.")) {
    //         $results[] = new TestResult('Connected to database as ' . DB_USER . '@' . DB_HOST, STATUS_OK);
    //     } else {
    //         $results[] = new TestResult('Failed to connect to database. <br> PgSQL said: ' . mysqli_error(), STATUS_ERROR);
    //         $mysqli_ok = false;
    //     }
    // } elseif($default == 'sqlsrv') {
    // }
    // ---------------------------------------------------
    //  Validators
    // ---------------------------------------------------
// dd($results);
    ?><p class="setup-actions step"><?php
    foreach ($results as $result) {
        print '<br><span class="' . strtolower($result->status) . '">' . $libelles[$result->status] . '</span> &mdash; ' . $result->message . '';
    } // foreach
    ?> </p>
    <!-- </ul> -->
<?php } else { ?>
    <br/>
    <ul>
        <li><p>La connexion n’a pas pu être testée. Vérifiez que le serveur de base de données est lancé et que PHP gère les sessions.</p></li>
    </ul>
    <p>Une fois le problème corrigé, <a href="{{ URL::route('configuration') }}">reprenez l’installation</a>.</p>
    <?php $mysqli_ok = null; ?>
<?php } ?>

<?php if ($mysqli_ok !== null) { ?>
    <?php if ($mysqli_ok) { ?>

        <div class="woocommerce-message woocommerce-tracker" >
            <p id="pass">Connexion à la base réussie</p>
        </div>

        <script src="{{asset("lb-faveo/js/ajax-jquery.min.js")}}"></script>

        <span id="wait"></span>

        {!! Form::open( ['id'=>'form','method' => 'POST'] )!!}
        {{-- <input type="hidden" name="_token" value="{{ csrf_token() }}"> --}}
        <!-- <b>default</b><br> -->
        <input type="hidden" name="default" value="{!! $default !!}"/>
        <!-- <b>Host</b><br> -->
        <input type="hidden"  name="host" value="{!! $host !!}"/>
        <!-- <b>Database Name</b><br> -->
        <input type="hidden" name="databasename" value="{!! $databasename !!}"/>
        <!-- <b>User Name</b><br> -->
        <input type="hidden" name="username" value="{!! $username !!}"/>
        <!-- <b>User Password</b><br> -->
        <input type="hidden" name="password" value="{!! $password !!}"/>
        <!-- <b>Port</b><br> -->
        <input type="hidden" name="port" value="{!! $port !!}"/>
        <!-- Dummy data installation -->
        <input type="hidden" name="dummy_install" value="{!! $dummy_install !!}"/>

        <input type="submit" style="display:none;">

        </form>

        <div id="show" style="display:none;">
            <div class="row">
                <div class="col-md-2">
                </div>
                <div class="col-md-9" style="text-align: center"id='loader' >
                    <img src="{{asset("lb-faveo/media/images/gifloader.gif")}}"><br/><br/><br/>
                </div>
            </div>
        </div>

        <div style="border-bottom: 1px solid #eee;">
            <p class="setup-actions step" id="retry">
                <a href="{{ URL::route('account') }}" class="pull-right" id="next" style="text-color:black"><input type="submit" id="submitme" class="button-primary button button-large button-next" value="Continuer"> </a>
                <a href="{{ URL::route('configuration') }}" class="button button-large button-next" style="float: left">Précédent</a>
            </p>
        </div>

        <br/>

        <script type="text/javascript">
        // submit a ticket
        $(document).ready(function () {
            $("#form").submit();
        });
        // Edit a ticket
        $('#form').on('submit', function () {
            $.ajax({
                type: "GET",
                url: "{!! url('create/env') !!}",
                dataType: "json",
                data: $(this).serialize(),
                beforeSend: function () {
                    $("#conn").hide();
                    $("#show").show();
                    $("#wait").show();
                },
                success: function (response) {
                    var data=response.result;
                    console.log(data);
                    var message = data.success;
                    var next = data.next;
                    var api = data.api;
                    $('#submitme').attr('disabled','disabled');
                    $('#wait').append('<ul><li>'+message+'</li><li class="seco">'+next+'...</li></ul>');
                    callApi(api);
                },
                error: function(response){
                    var data=response.responseJSON.result;
                    $('#wait').append('<ul><li style="color:red">'+data.error+'</li></ul>');
                    $('#loader').hide();
                    $('#next').find('#submitme').hide();
                    $('#retry').append('<input type="button" id="submitm" class="button-primary button button-large button-next" value="Réessayer" onclick="reload()">');
                    
                }
            })
            return false;
        });

        function callApi(api) {
            $.ajax({
                type: "GET",
                url: api,
                dataType: "json",
                data: $(this).serialize(),
                success: function (response) {
                    var data=response.result;
                    console.log(data);
                    var message = data.success;
                    var next = data.next;
                    var api = data.api;
                    $("#wait").find('.seco').remove();
                    $('#wait ul').append('<li>'+message+'</li><li class="seco">'+next+'...</li>');
                    if (!api) {
                        $('#loader').hide();
                        $('#next').find('#submitme').show();
                        $('#submitme').removeAttr('disabled');
                        $('.seco').hide();
                    } else {
                        callApi(api);
                    }
                },
                error: function(response){
                    console.log(response);
                    var data=response.responseJSON.result;
                    $('#wait').append('<p style="color:red">'+data.error+'</p>');
                    $('#loader').hide();
                    $('#next').find('#submitme').hide();
                    $('#retry').append('<input type="button" id="submitm" class="button-primary button button-large button-next" value="Réessayer" onclick="reload()">');
                }
            });
        }
        function reload(){
            $('#retry').find('#submitm').remove();
            $('#loader').show();
            $('#wait').find('ol').remove();
            $.ajax({
                type: "GET",
                url: "{!! url('create/env') !!}",
                dataType: "json",
                data: $(this).serialize(),
                beforeSend: function () {
                    $("#conn").hide();
                    $("#show").show();
                    $("#wait").show();
                },
                success: function (response) {
                    var data=response.result;
                    console.log(data);
                    var message = data.success;
                    var next = data.next;
                    var api = data.api;
                    $('#submitme').attr('disabled','disabled');
                    $('#wait').append('<ul><li>'+message+'</li><li class="seco">'+next+'...</li></ul>');
                    callApi(api);
                },
                error: function(response){
                    var data=response.responseJSON.result;
                    $('#wait').append('<ul><li style="color:red">'+data.error+'</li></ul>');
                    $('#loader').hide();
                    $('#next').find('#submitme').hide();
                    $('#retry').append('<input type="button" id="submitm" class="button-primary button button-large button-next" value="Réessayer" onclick="reload()">');
                    
                }
            })
            
        }
        </script>

    <?php } else { ?>
        <div class="woocommerce-message woocommerce-tracker" >
            <p id="fail">La base ne convient pas ou ne répond pas</p>
        </div>
        <p>Le détail est indiqué plus haut. Points à vérifier :</p>
        <ul>
            <li>le nom d’utilisateur et le mot de passe ;</li>
            <li>l’adresse du serveur et le port ;</li>
            <li>que le serveur de base de données est bien lancé et que la base est vide.</li>
        </ul>
        <p>En cas de doute, demandez ces informations à votre hébergeur.</p>


        <div  style="border-bottom: 1px solid #eee;">
            @if(Cache::has('step4')) <?php Cache::forget('step4') ?> @endif
            <p class="setup-actions step">
                <input type="button" id="submitme" class="button-danger button button-large button-next" style="background-color: #d43f3a;color:#fff;" value="Continuer" disabled>
                <a href="{{URL::route('configuration')}}" class="button button-large button-next" style="float: left;">Précédent</a>
            </p>
        </div>
        <br/><br/>
    <?php } // if  ?>
    <div id="legend">
        {{-- <ul> --}}
        <p class="setup-actions step">
            <span class="ok">OK</span> &mdash; Tout va bien<br/>
            <span class="warning">Attention</span> &mdash; Pas bloquant, mais conseillé pour certaines fonctions<br/>
            <span class="error">Erreur</span> &mdash; Indispensable : FoveaDesk ne peut pas fonctionner sans<br/>
        </p>
        {{-- </ul> --}}
    </div>
<?php } // if  ?>

@stop