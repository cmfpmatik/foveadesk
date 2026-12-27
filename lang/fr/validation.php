<?php

return [

    /*
      |--------------------------------------------------------------------------
      | Validation Language Lines
      |--------------------------------------------------------------------------
      |
      | The following language lines contain the default error messages used by
      | the validator class. Some of these rules have multiple versions such
      | as the size rules. Feel free to tweak each of these messages here.
      |
     */

    'accepted'   => 'Le :attribute doit être accepté.',
    'active_url' => 'Le :attribute n\'est pas une URL valide.',
    'after'      => 'Le :attribute doit être une date après la date :date.',
    'alpha'      => 'Le :attribute ne peut contenir que des lettres.',
    'alpha_dash' => 'Le :attribute ne peut contenir que des lettres, des nombres, et des tirets.',
    'alpha_num'  => 'Le :attribute ne peut contenir que des lettres et des nombres.',
    'array'      => 'Le :attribute doit être un tableau.',
    'before'     => 'Le :attribute doit être une date avant la date :date.',
    'between'    => [
        'numeric' => 'Le :attribute doit être entre :min et :max.',
        'file'    => 'Le :attribute doit être entre :min et :max ko.',
        'string'  => 'Le :attribute doit être entre :min et :max caractères.',
        'array'   => 'Le :attribute doit avoir entre :min et :max éléments.',
    ],
    'boolean'        => 'Le champ :attribute doit être vrai ou faux.',
    'confirmed'      => 'Le :attribute confirmation ne correspond pas.',
    'date'           => 'Le :attribute n\'est pas une date valide.',
    'date_format'    => 'Le :attribute ne correspond pas au format :format.',
    'different'      => 'Le :attribute et :other doivent être différents.',
    'digits'         => 'Le :attribute doit être composé de :digits numéros.',
    'digits_between' => 'Le :attribute doit être entre :min et :max numéros.',
    'email'          => 'Le :attribute doit être une adresse email valide.',
    'filled'         => 'Le :attribute field is required.',
    'exists'         => 'Le :attribute sélectionné est invalide.',
    'image'          => 'Le :attribute doit être une image.',
    'in'             => 'Le :attribute sélectionné est invalide.',
    'integer'        => 'Le :attribute doit être un entier.',
    'ip'             => 'Le :attribute doit être une adresse IP valide.',
    'max'            => [
        'numeric' => 'Le :attribute ne peut pas être plus grand que :max.',
        'file'    => 'Le :attribute ne peut pas être plus grand que :max Ko.',
        'string'  => 'Le :attribute ne peut pas être plus grand que :max caractères.',
        'array'   => 'Le :attribute ne peut pas avoir plus de :max éléments.',
    ],
    'mimes' => 'Le :attribute doit être un fichier de type: :values.',
    'min'   => [
        'numeric' => 'Le :attribute doit être au moins :min.',
        'file'    => 'Le :attribute doit être au moins :min ko.',
        'string'  => 'Le :attribute doit être au moins :min caractères.',
        'array'   => 'Le :attribute doit au moins avoir :min éléments.',
    ],
    'not_in'               => 'Le :attribute sélectionné est invalide.',
    'numeric'              => 'Le :attribute doit être un nombre.',
    'regex'                => 'Le format de :attribute est invalide.',
    'required'             => 'Le champ :attribute est obligatoire.',
    'required_if'          => 'Le champ :attribute est obligatoire quand :other vaut :value.',
    'required_with'        => 'Le champ :attribute est requis lorsque :values is present.',
    'required_with_all'    => 'Le champ :attribute est requis lorsque :values is present.',
    'required_without'     => 'Le champ :attribute est requis lorsque :values is not present.',
    'required_without_all' => 'Le champ :attribute est requis lorsque pas de :values sont présents.',
    'same'                 => 'Le champ :attribute et :other doivent correspondre.',
    'size'                 => [
        'numeric' => 'Le :attribute doit être de :size.',
        'file'    => 'Le :attribute doit être de :size ko.',
        'string'  => 'Le :attribute doit être de :size caractères.',
        'array'   => 'Le :attribute doit contenir :size éléments.',
    ],
    'unique'   => 'La valeur du champ :attribute est déjà utilisée.',
    'url'      => 'Le format de :attribute est invalide.',
    'timezone' => 'Le :attribute doit être une zone valide.',
    /*
      |--------------------------------------------------------------------------
      | Custom Validation Language Lines
      |--------------------------------------------------------------------------
      |
      | Here you may specify custom validation messages for attributes using the
      | convention "attribute.rule" to name the lines. This makes it quick to
      | specify a specific custom language line for a given attribute rule.
      |
     */
    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],
    /*
      |--------------------------------------------------------------------------
      | Custom Validation Attributes
      |--------------------------------------------------------------------------
      |
      | The following language lines are used to swap attribute place-holders
      | with something more reader friendly such as E-Mail Address instead
      | of "email". This simply helps us make messages a little cleaner.
      |
     */
    'attributes' => [],

    // complements du 27/12/2026
    'accepted_if' => 'Le champ :attribute doit être accepté quand :other vaut :value.',
    'after_or_equal' => 'Le champ :attribute doit être une date égale ou postérieure au :date.',
    'ascii' => 'Le champ :attribute ne peut contenir que des caractères et symboles simples.',
    'before_or_equal' => 'Le champ :attribute doit être une date égale ou antérieure au :date.',
    'current_password' => 'Le mot de passe est incorrect.',
    'date_equals' => 'Le champ :attribute doit être une date égale au :date.',
    'decimal' => 'Le champ :attribute doit comporter :decimal décimales.',
    'declined' => 'Le champ :attribute doit être refusé.',
    'declined_if' => 'Le champ :attribute doit être refusé quand :other vaut :value.',
    'dimensions' => 'Les dimensions de l\'image :attribute sont invalides.',
    'distinct' => 'Le champ :attribute contient une valeur en double.',
    'doesnt_end_with' => 'Le champ :attribute ne doit pas se terminer par : :values.',
    'doesnt_start_with' => 'Le champ :attribute ne doit pas commencer par : :values.',
    'ends_with' => 'Le champ :attribute doit se terminer par : :values.',
    'enum' => 'La valeur choisie pour :attribute est invalide.',
    'file' => 'Le champ :attribute doit être un fichier.',
    'gt' => [
        'array' => 'Le champ :attribute doit contenir plus de :value éléments.',
        'file' => 'Le champ :attribute doit dépasser :value ko.',
        'numeric' => 'Le champ :attribute doit être supérieur à :value.',
        'string' => 'Le champ :attribute doit comporter plus de :value caractères.',
    ],
    'gte' => [
        'array' => 'Le champ :attribute doit contenir au moins :value éléments.',
        'file' => 'Le champ :attribute doit faire au moins :value ko.',
        'numeric' => 'Le champ :attribute doit être supérieur ou égal à :value.',
        'string' => 'Le champ :attribute doit comporter au moins :value caractères.',
    ],
    'in_array' => 'Le champ :attribute n\'existe pas dans :other.',
    'ipv4' => 'Le champ :attribute doit être une adresse IPv4 valide.',
    'ipv6' => 'Le champ :attribute doit être une adresse IPv6 valide.',
    'json' => 'Le champ :attribute doit être un texte JSON valide.',
    'lowercase' => 'Le champ :attribute doit être en minuscules.',
    'lt' => [
        'array' => 'Le champ :attribute doit contenir moins de :value éléments.',
        'file' => 'Le champ :attribute doit faire moins de :value ko.',
        'numeric' => 'Le champ :attribute doit être inférieur à :value.',
        'string' => 'Le champ :attribute doit comporter moins de :value caractères.',
    ],
    'lte' => [
        'array' => 'Le champ :attribute ne doit pas contenir plus de :value éléments.',
        'file' => 'Le champ :attribute ne doit pas dépasser :value ko.',
        'numeric' => 'Le champ :attribute doit être inférieur ou égal à :value.',
        'string' => 'Le champ :attribute ne doit pas dépasser :value caractères.',
    ],
    'mac_address' => 'Le champ :attribute doit être une adresse MAC valide.',
    'max_digits' => 'Le champ :attribute ne doit pas dépasser :max chiffres.',
    'mimetypes' => 'Le champ :attribute doit être un fichier de type : :values.',
    'min_digits' => 'Le champ :attribute doit comporter au moins :min chiffres.',
    'multiple_of' => 'Le champ :attribute doit être un multiple de :value.',
    'not_regex' => 'Le format du champ :attribute est invalide.',
    'password' => [
        'letters' => 'Le champ :attribute doit contenir au moins une lettre.',
        'mixed' => 'Le champ :attribute doit contenir au moins une majuscule et une minuscule.',
        'numbers' => 'Le champ :attribute doit contenir au moins un chiffre.',
        'symbols' => 'Le champ :attribute doit contenir au moins un symbole.',
        'uncompromised' => 'La valeur de :attribute figure dans une fuite de données. Choisissez-en une autre.',
    ],
    'present' => 'Le champ :attribute doit être présent.',
    'prohibited' => 'Le champ :attribute est interdit.',
    'prohibited_if' => 'Le champ :attribute est interdit quand :other vaut :value.',
    'prohibited_unless' => 'Le champ :attribute est interdit sauf si :other est parmi :values.',
    'prohibits' => 'Le champ :attribute interdit la présence de :other.',
    'required_array_keys' => 'Le champ :attribute doit contenir des entrées pour : :values.',
    'required_if_accepted' => 'Le champ :attribute est obligatoire quand :other est accepté.',
    'required_unless' => 'Le champ :attribute est obligatoire sauf si :other est parmi :values.',
    'starts_with' => 'Le champ :attribute doit commencer par : :values.',
    'string' => 'Le champ :attribute doit être un texte.',
    'uploaded' => 'L\'envoi du fichier :attribute a échoué.',
    'uppercase' => 'Le champ :attribute doit être en majuscules.',
    'ulid' => 'Le champ :attribute doit être un ULID valide.',
    'uuid' => 'Le champ :attribute doit être un UUID valide.',
];
