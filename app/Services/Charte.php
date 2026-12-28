<?php

namespace App\Services;

use App\Model\helpdesk\Settings\Company;

/**
 * Couleurs de l'entreprise, choisies dans Administration > Entreprise.
 * Sans réglage, aucun style n'est ajouté : le site garde ses couleurs d'origine.
 */
class Charte
{
    /** Couleur au format #rrggbb, en minuscules, ou null si elle n'est pas valable. */
    public static function valide($couleur)
    {
        $couleur = strtolower(trim((string) $couleur));

        return preg_match('/\A#[0-9a-f]{6}\z/', $couleur) ? $couleur : null;
    }

    private static function rvb($couleur)
    {
        return array_map('hexdec', str_split(substr($couleur, 1), 2));
    }

    private static function luminance($couleur)
    {
        [$r, $v, $b] = array_map(function ($c) {
            $c /= 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, self::rvb($couleur));

        return 0.2126 * $r + 0.7152 * $v + 0.0722 * $b;
    }

    /** Écart de clarté entre deux couleurs (règle WCAG), de 1 à 21. */
    public static function contraste($a, $b)
    {
        $a = self::luminance($a) + 0.05;
        $b = self::luminance($b) + 0.05;

        return max($a, $b) / min($a, $b);
    }

    /** Texte blanc tant qu'il reste lisible sur ce fond, sinon texte foncé. */
    public static function texteSur($fond)
    {
        return self::contraste($fond, '#ffffff') >= 3 ? '#ffffff' : '#212529';
    }

    public static function assombrir($couleur, $part)
    {
        return vsprintf('#%02x%02x%02x', array_map(fn ($c) => (int) round($c * (1 - $part)), self::rvb($couleur)));
    }

    /** Assombrit une couleur trop claire pour servir de texte sur fond blanc. */
    public static function lisible($couleur)
    {
        for ($i = 0; $i < 30 && self::contraste($couleur, '#ffffff') < 3; $i++) {
            $couleur = self::assombrir($couleur, 0.06);
        }

        return $couleur;
    }

    /** Balise <style> pour un espace : « client » ou « equipe » (agents et administrateurs). */
    public static function style($espace)
    {
        try {
            $c = Company::where('id', 1)->first();
        } catch (\Throwable $e) {
            return '';
        }
        if (!$c) {
            return '';
        }
        $css = self::css($espace, $c->couleur_principale, $c->couleur_secondaire, $c->couleur_menu);

        return $css === '' ? '' : "<style id=\"charte\">\n".$css."</style>\n";
    }

    /**
     * Couleurs de l'entreprise dans un modèle de mail : couleurs d'accent d'origine et liens sans style.
     * À appeler avant d'insérer le contenu d'un ticket, qui ne doit pas être modifié.
     */
    public static function mail($html)
    {
        try {
            $p = self::valide(Company::where('id', 1)->value('couleur_principale'));
        } catch (\Throwable $e) {
            $p = null;
        }
        if (!$p || !is_string($html) || $html === '') {
            return $html;
        }
        // La même couleur sert de texte sur fond blanc et de fond sous un texte blanc.
        $c = self::lisible($p);
        $html = str_ireplace(['#337ab7', '#158cca', '#3ab4ff', '#0a8cce'], $c, $html, $accents);
        if (!$accents) {
            // Modèle sans mise en forme : un fin bandeau porte la couleur.
            $html = '<div style="height:4px;line-height:4px;font-size:1px;background-color:'.$c.';margin:0 0 16px;">&nbsp;</div>'.$html;
        }

        return preg_replace('/<a\b(?=\s)(?![^>]*\sstyle\s*=)/i', '<a style="color:'.$c.'"', $html) ?? $html;
    }

    public static function css($espace, $principale, $secondaire, $menu)
    {
        $p = self::valide($principale);
        $s = self::valide($secondaire) ?: ($p ? self::assombrir($p, 0.15) : null);
        $m = self::valide($menu);
        // « html body » passe avant les styles des pages, y compris ceux écrits dans les balises.
        $r = [];

        if ($p) {
            $tp = self::texteSur($p);
            $lien = self::lisible($p);
            $r[':root'] = "--charte-principale:$p;--charte-texte:$tp";
            $r['html body .btn-primary, html body .btn-custom, html body .btn-info'] = "background-color:$p!important;border-color:$p!important;color:$tp!important";
            $r['html body a'] = "color:$lien";
            $r['html body .page-item.active .page-link, html body .pagination > .active > a, html body .pagination > .active > span'] = "background-color:$p!important;border-color:$p!important;color:$tp!important";
            if ($espace === 'client') {
                $r['html body .site-hero'] = "background:$p";
                $r['html body .site-hero, html body .site-hero a, html body .site-hero li, html body .site-hero .breadcrumb-item::before'] = "color:$tp!important";
                $r['html body .site-navigation li.active > a, html body .site-navigation li:hover > a, html body .site-navigation li > a:hover, html body .site-navigation li > a:focus, html body .site-navigation .navbar-login a:not(.collapsed)'] = "color:$lien!important";
                $r['html body .site-navigation li > .btn:hover, html body .site-navigation li > .btn'] = "color:$tp!important";
                $r['html body .widgetitemtitle'] = "color:$lien!important";
                $r['html body i.line, html body #ban_ner'] = "border-color:$p!important";
                $r['html body .badge-pill'] = "background:$p!important;color:$tp!important";
                $r['html body .btn .submit-btn'] = 'color:inherit!important';
            } else {
                $r['html body .bg-primary, html body .badge-primary, html body .card-primary:not(.card-outline) > .card-header, html body .nav-pills .nav-link.active'] = "background-color:$p!important;color:$tp!important";
                $r['html body .card-primary.card-outline'] = "border-top-color:$p";
                $r['html body .text-primary'] = "color:$lien!important";
                $r['html body .main-header .nav-link.active'] = "color:$lien!important";
            }
        }
        if ($s) {
            $ts = self::texteSur($s);
            $r['html body .btn-primary:hover, html body .btn-primary:focus, html body .btn-primary:active, html body .btn-custom:hover, html body .btn-custom:focus, html body .btn-custom:active, html body .btn-info:hover, html body .btn-info:focus, html body .btn-info:active'] = "--charte-principale:$s;background-color:$s!important;border-color:$s!important;color:$ts!important";
            $r['html body a:hover, html body a:focus'] = 'color:'.self::lisible($s);
            if ($espace === 'client') {
                $r['html body .nav-categories li .badge'] = "background:$s;color:$ts";
            }
        }
        if ($m && $espace !== 'client') {
            $tm = self::texteSur($m);
            $voile = $tm === '#ffffff' ? '255,255,255' : '0,0,0';
            $r['html body .main-sidebar'] = "background-color:$m!important";
            $r['html body .main-sidebar .sidebar, html body .main-sidebar .sidebar a, html body .main-sidebar .sidebar .nav-link, html body .main-sidebar .sidebar .nav-header, html body .main-sidebar .user-panel a'] = "color:$tm!important";
            $r['html body .main-sidebar .user-panel'] = "border-bottom-color:rgba($voile,.2)";
            $r['html body .main-sidebar .nav-sidebar .nav-link:hover, html body .main-sidebar .nav-sidebar > .nav-item.menu-open > .nav-link'] = "background-color:rgba($voile,.12)!important";
        }
        if ($p && $espace !== 'client') {
            // Principale et menu presque identiques : l'entrée active reste visible grâce à un voile.
            $actif = $m && self::contraste($p, $m) < 1.25
                ? "background-color:rgba($voile,.25)!important;color:$tm!important"
                : 'background-color:'.$p.'!important;color:'.self::texteSur($p).'!important';
            $r['html body .main-sidebar .sidebar .nav-sidebar .nav-item > .nav-link.active, html body .main-sidebar .sidebar .nav-sidebar .nav-item > .nav-link.active:hover'] = $actif;
        }

        $css = '';
        foreach ($r as $selecteur => $regles) {
            $css .= $selecteur.'{'.$regles."}\n";
        }

        return $css;
    }
}
