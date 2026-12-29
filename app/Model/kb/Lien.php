<?php

namespace App\Model\kb;

use Illuminate\Database\Eloquent\Model;

/** Lien utile, visible des agents et des administrateurs. */
class Lien extends Model
{
    protected $table = 'kb_liens';

    protected $fillable = ['rubrique', 'nom', 'url', 'description'];

    protected $casts = ['icone_le' => 'datetime'];

    protected static function booted()
    {
        // Enregistrer un lien relance la recherche de son icône
        static::saving(function ($lien) {
            $lien->icone_le = null;
            if ($lien->isDirty('url')) {
                $lien->icone = null;
            }
        });
    }

    /** Icône jamais cherchée, ou introuvable il y a plus d'une semaine. */
    public function getIconeAChercherAttribute()
    {
        return !$this->icone_le || (!$this->icone && $this->icone_le->lt(now()->subWeek()));
    }

    public function getHoteAttribute()
    {
        return preg_replace('/^www\./', '', strtolower((string) parse_url($this->url, PHP_URL_HOST)));
    }

    /** Adresse habituelle de l'icône, pour un site que seul le navigateur peut joindre. */
    public function getFaviconAttribute()
    {
        $port = parse_url($this->url, PHP_URL_PORT);

        return parse_url($this->url, PHP_URL_SCHEME).'://'.parse_url($this->url, PHP_URL_HOST).($port ? ':'.$port : '').'/favicon.ico';
    }

    public function getInitialeAttribute()
    {
        return mb_strtoupper(mb_substr(trim($this->nom), 0, 1));
    }

    /** Teinte de la pastille, toujours la même pour un même site. */
    public function getTeinteAttribute()
    {
        return crc32($this->hote) % 360;
    }
}
