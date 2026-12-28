<?php

namespace App\Model\kb;

use Illuminate\Database\Eloquent\Model;

/** Lien utile, visible des agents et des administrateurs. */
class Lien extends Model
{
    protected $table = 'kb_liens';

    protected $fillable = ['rubrique', 'nom', 'url', 'description'];
}
