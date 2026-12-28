<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta name="viewport" content="width=device-width">
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
        <title>FoveaDesk</title>
        <link href="{{asset(config('foveadesk.icone'))}}"  rel="shortcut icon" />
        <link href="//code.jquery.com/ui/1.11.4/themes/smoothness/jquery.ui.css" rel="stylesheet" />
        <link href="{{asset("lb-faveo/css/load-styles.css")}}" rel="stylesheet" type="text/css" />
        <link href="{{asset("lb-faveo/css/css.css")}}" rel="stylesheet" type="text/css" />
        <link href="{{asset("lb-faveo/css/admin.css")}}" rel="stylesheet" type="text/css" />
        <link href="{{asset("lb-faveo/css/setup.css")}}" rel="stylesheet" type="text/css" />
        <link href="{{asset("lb-faveo/css/activation.css")}}" rel="stylesheet" type="text/css" />
        <link href="{{asset("lb-faveo/css/style.css")}}" rel="stylesheet" type="text/css" />
        <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.5.0/css/font-awesome.min.css" rel="stylesheet" type="text/css" />
        <link href="{{asset("lb-faveo/css/ggpopover.css")}}" rel="stylesheet" type="text/css" />
        <link href="{{asset("lb-faveo/css/prism.css")}}" rel="stylesheet" type="text/css" />
        <link href="{{asset("lb-faveo/css/chosen.css")}}" rel="stylesheet" type="text/css" />
    </head>
    <body class="setup wp-core-ui">
        <center><img src="{{asset("lb-faveo/media/images/foveadesk.png")}}" alt="FoveaDesk" width="300" style="margin-bottom: 24px;"></center>
    <ol class="setup-steps">
        <li class="@yield('environment')">Vérification du serveur</li>
        <li class="@yield('license')">Licence</li>
        <li class="@yield('database')">Base de données</li>
        <li class="@yield('locale')">Compte et langue</li>
        <li class="@yield('ready')">Terminé</li>
    </ol>
    <div class="setup-content">
        @yield('content')
    </div>
    <p style="text-align: center;">FoveaDesk, basé sur <a target="_blank" href="https://github.com/faveosuite/faveo-helpdesk">Faveo Helpdesk Community</a>.<br>Copyright &copy; Ladybird Web Solution Pvt Ltd et contributeurs, licence OSL 3.0.</p>

    <script src="{{asset("lb-faveo/js/ggpopover.js")}}" type="text/javascript"></script>

    <script type="text/javascript">
        $('[data-toggle="popover"]').ggpopover();
    </script>

    <script src="{{asset("lb-faveo/js/chosen/chosen.jquery.js")}}" type="text/javascript"></script>

    <script src="{{asset("lb-faveo/js/prism.js")}}" type="text/javascript"></script>

    <script type="text/javascript">
        var config = {
            '.chosen-select': {},
            '.chosen-select-deselect': {
                allow_single_deselect: true
            },
            '.chosen-select-no-single': {
                disable_search_threshold: 10
            },
            '.chosen-select-no-results': {
                no_results_text: 'Aucun résultat pour'
            },
            '.chosen-select-width': {
                width: "95%"
            }
        }
        for (var selector in config) {
            $(selector).chosen(config[selector]);
        }
    </script>

</body>
</html>