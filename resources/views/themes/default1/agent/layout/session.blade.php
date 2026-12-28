{{-- Page restée ouverte après l'expiration de la session : le jeton est renouvelé et la demande renvoyée une fois. --}}
<script type="text/javascript">
(function ($) {
    var messageSession = @json(Lang::get('lang.session-perdue'));
    var utilisateur = @json(Auth::id());

    function avecJeton(donnees, jeton) {
        if (window.FormData && donnees instanceof FormData) {
            donnees.set('_token', jeton);
        } else if (typeof donnees === 'string') {
            donnees = donnees.replace(/(^|&)_token=[^&]*/, '$1_token=' + encodeURIComponent(jeton));
        } else if ($.isPlainObject(donnees) && '_token' in donnees) {
            donnees = $.extend({}, donnees, {_token: jeton});
        }
        return donnees;
    }

    $.ajaxPrefilter(function (options, origine) {
        if (options.crossDomain || options.dejaRenvoyee || /^(GET|HEAD)$/i.test(options.type || 'GET')) {
            return;
        }
        var erreur = options.error, fin = options.complete, attente = false;

        options.error = function (xhr, statut, detail) {
            var contexte = this, parametres = arguments;
            // 402 : réponse du serveur quand le jeton de session n'est plus valable, avant tout traitement.
            if (xhr.status !== 402) {
                return erreur && erreur.apply(contexte, parametres);
            }
            attente = true;
            $.ajax({url: @json(route('session.jeton')), dataType: 'json', cache: false}).always(function (reponse, resultat) {
                if (resultat === 'success' && reponse.jeton && String(reponse.utilisateur) === String(utilisateur)) {
                    $('meta[name=_token]').attr('content', reponse.jeton);
                    $('input[name=_token]').val(reponse.jeton);
                    $.ajaxSetup({headers: {'X-CSRF-Token': reponse.jeton}});
                    $.ajax($.extend({}, origine, {data: avecJeton(origine.data, reponse.jeton), dejaRenvoyee: true}));
                    return;
                }
                xhr.responseJSON = {result: {fails: messageSession}, erreur: messageSession};
                if (erreur) {
                    erreur.apply(contexte, parametres);
                } else {
                    alert(messageSession);
                }
                if (fin) {
                    fin.call(contexte, xhr, statut);
                }
            });
        };
        options.complete = function () {
            if (!attente && fin) {
                fin.apply(this, arguments);
            }
        };
    });
})(jQuery);
</script>
