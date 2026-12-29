<div class="card card-light" id="temps-passe">
    @include('themes.default1.agent.helpdesk.temps.bloc')
</div>
<script type="text/javascript">
(function ($) {
    var zone = $('#temps-passe');

    function envoyer(url, donnees) {
        var boutons = zone.find('button').prop('disabled', true);
        zone.find('.temps-erreur').hide();
        $.ajax({
            type: 'POST', url: url, data: donnees, dataType: 'json',
            success: function (reponse) { zone.html(reponse.html); },
            error: function (xhr) {
                boutons.prop('disabled', false);
                zone.find('.temps-erreur').text((xhr.responseJSON && xhr.responseJSON.erreur) || @js(__('The time was not saved. Please try again.'))).show();
            }
        });
    }

    function remplir(ligne) {
        var f = zone.find('.temps-form');
        $.each(['ligne', 'jour', 'heures', 'minutes', 'type', 'commentaire'], function (i, nom) {
            f.find('[name=' + nom + ']').val(ligne[nom]);
        });
        f.find('.temps-libelle').text(ligne.ligne ? @js(__('Save')) : @js(__('Add')));
        f.find('.temps-annuler').toggle(!!ligne.ligne);
        f.find('[name=heures]').trigger('focus');
    }

    zone.on('submit', '.temps-form', function (e) {
        e.preventDefault();
        envoyer(this.action, $(this).serialize());
    }).on('click', '.temps-modifier', function () {
        remplir({ligne: this.dataset.ligne, jour: this.dataset.jour, heures: this.dataset.heures, minutes: this.dataset.minutes, type: this.dataset.type, commentaire: this.dataset.commentaire});
    }).on('click', '.temps-annuler', function () {
        var f = zone.find('.temps-form')[0];
        remplir({ligne: '', jour: f.dataset.aujourdhui, heures: '', minutes: '', type: $(f).find('option[selected]').val(), commentaire: ''});
    }).on('click', '.temps-supprimer', function () {
        if (confirm(@js(__('Delete this time line?')))) {
            envoyer(this.dataset.url, {_token: zone.find('[name=_token]').val()});
        }
    });
})(jQuery);
</script>
