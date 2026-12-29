<?php

namespace App\Model\helpdesk\Ratings;

use App\BaseModel;

class Rating extends BaseModel
{
    protected $table = 'ratings';

    protected $fillable = [

        'name', 'display_order', 'allow_modification', 'rating_scale', 'rating_area', 'restrict',
    ];

    /** Nom affiché, traduit s'il est connu. Les formulaires gardent « name », qui sert à retrouver l'avis. */
    public function getNomAttribute()
    {
        $nom = __($this->name);

        return is_string($nom) ? $nom : $this->name;
    }
}
