<?php

return [

    // Adresse prévenue quand un e-mail reçu n'a pas pu être enregistré. Vide : aucune alerte.
    'mail_alertes' => env('FOVEADESK_ALERT_EMAIL', ''),

    // Numéro du département des alertes de supervision (tickets ouverts par l'API).
    // Le client y reçoit un court message, le diagnostic passe en note interne. Vide : fonction désactivée.
    'departement_alertes' => env('FOVEADESK_ALERT_DEPARTMENT'),

    // Logo joint aux e-mails, dans le dossier public. Les modèles l'appellent par son adresse complète.
    'logo_mail' => env('FOVEADESK_MAIL_LOGO', 'lb-faveo/media/images/logo-mail.png'),


    // Liens du site en https. L'installation le règle selon l'adresse utilisée.
    'https' => env('FOVEADESK_HTTPS', true),

    // Icône de l'onglet du navigateur, dans le dossier public.
    'icone' => env('FOVEADESK_ICON', 'lb-faveo/media/images/foveadesk.ico'),

    // Dépôt indiqué à la fin de l'installation.
    'depot' => 'https://github.com/cmfpmatik/foveadesk',
];
