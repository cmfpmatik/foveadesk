<?php

namespace App\Services;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;

/**
 * Cherche l'icône d'un site web, sans passer par un service tiers.
 * Seule la page d'accueil du site est lue, jamais l'adresse complète du lien.
 */
class IconeSite
{
    const TAILLE_PAGE = 300000;
    const TAILLE_IMAGE = 200000;
    const TAILLE_GARDEE = 40000;

    private $fin;

    /** Icône sous forme d'adresse data:, ou null si aucune n'est trouvée. */
    public function chercher($url)
    {
        $this->fin = microtime(true) + 12;
        $hote = parse_url($url, PHP_URL_HOST);
        $schema = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!$hote || !in_array($schema, ['http', 'https'])) {
            return null;
        }
        $port = parse_url($url, PHP_URL_PORT);
        $repond = false;
        if ($icone = $this->surLeSite($schema.'://'.$hote.($port ? ':'.$port : '').'/', $repond)) {
            return $icone;
        }
        // sso.exemple.fr répond mais n'a pas d'icône : celle de exemple.fr convient
        $parties = explode('.', $hote);
        if ($repond && count($parties) > 2 && !filter_var($hote, FILTER_VALIDATE_IP)) {
            return $this->surLeSite('https://'.implode('.', array_slice($parties, -2)).'/', $repond);
        }

        return null;
    }

    private function surLeSite($accueil, &$repond)
    {
        $adresses = [];
        if ($page = $this->lire($accueil, self::TAILLE_PAGE, true)) {
            $repond = true;
            $adresses = $this->annoncees($page['corps'], $page['url']);
        }
        $adresses[] = $accueil.'favicon.ico';
        foreach (array_unique($adresses) as $adresse) {
            $image = $this->lire($adresse, self::TAILLE_IMAGE, false);
            if ($image && $image['code'] == 200 && $icone = $this->preparer($image['corps'])) {
                return $icone;
            }
        }

        return null;
    }

    /** Trois meilleures icônes annoncées par la page, au plus près de 48 pixels. */
    private function annoncees($html, $page)
    {
        $trouvees = [];
        preg_match_all('/<link\b[^>]*>/i', $html, $balises);
        foreach ($balises[0] as $balise) {
            $attributs = [];
            preg_match_all('/([a-z-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $balise, $m, PREG_SET_ORDER);
            foreach ($m as $a) {
                $attributs[strtolower($a[1])] = html_entity_decode(end($a), ENT_QUOTES);
            }
            $rel = preg_split('/\s+/', strtolower($attributs['rel'] ?? ''));
            $apple = in_array('apple-touch-icon', $rel);
            if (empty($attributs['href']) || !($apple || in_array('icon', $rel))) {
                continue;
            }
            $taille = $apple ? 180 : 32;
            if (preg_match_all('/(\d+)x\d+/i', $attributs['sizes'] ?? '', $tailles)) {
                $taille = max(array_map('intval', $tailles[1]));
            } elseif (stripos($attributs['type'] ?? '', 'svg') !== false) {
                $taille = 48;
            }

            try {
                $adresse = (string) UriResolver::resolve(new Uri($page), new Uri(trim($attributs['href'])));
            } catch (\Throwable $e) {
                continue;
            }
            $ecart = $taille >= 48 ? $taille - 48 : 1000 - $taille;
            $trouvees[$adresse] = min($ecart, $trouvees[$adresse] ?? $ecart);
        }
        asort($trouvees);

        return array_slice(array_keys($trouvees), 0, 3);
    }

    /** Lit une adresse publique, en suivant au plus trois renvois contrôlés un par un. */
    private function lire($url, $maximum, $couper)
    {
        for ($renvoi = 0; $renvoi < 4; $renvoi++) {
            $reste = $this->fin - microtime(true);
            $hote = parse_url($url, PHP_URL_HOST);
            $schema = strtolower((string) parse_url($url, PHP_URL_SCHEME));
            if ($reste < 0.5 || !$hote || !in_array($schema, ['http', 'https']) || !$ip = $this->ipPublique($hote)) {
                return null;
            }
            $port = parse_url($url, PHP_URL_PORT) ?: ($schema == 'https' ? 443 : 80);
            $corps = '';
            $trop = false;
            $c = curl_init($url);
            curl_setopt_array($c, [
                // L'adresse contrôlée est bien celle qui est contactée
                CURLOPT_RESOLVE        => [$hote.':'.$port.':'.$ip],
                CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_PROXY          => '',
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT_MS     => (int) (min(5, $reste) * 1000),
                CURLOPT_ENCODING       => '',
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; FoveaDesk)',
                CURLOPT_WRITEFUNCTION  => function ($c, $bloc) use (&$corps, &$trop, $maximum) {
                    $corps .= $bloc;
                    $trop = strlen($corps) > $maximum;

                    return $trop ? 0 : strlen($bloc);
                },
            ]);
            $ok = curl_exec($c);
            $code = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
            $suite = curl_getinfo($c, CURLINFO_REDIRECT_URL);
            curl_close($c);
            if ($suite) {
                $url = $suite;
                continue;
            }

            return $code && ($ok || ($trop && $couper)) ? compact('code', 'corps', 'url') : null;
        }

        return null;
    }

    /** Une adresse interne n'est jamais contactée par le serveur. */
    private function ipPublique($hote)
    {
        $ips = filter_var($hote, FILTER_VALIDATE_IP) ? [$hote] : (gethostbynamel($hote) ?: []);
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return null;
            }
        }

        return $ips[0] ?? null;
    }

    /** Vérifie que le contenu est une image, puis l'allège. */
    private function preparer($contenu)
    {
        if (substr($contenu, 0, 4) === "\0\0\1\0") {
            $type = 'x-icon';
            $contenu = $this->allegerIco($contenu);
        } elseif ($infos = @getimagesizefromstring($contenu)) {
            if ($infos[0] > 2000 || $infos[1] > 2000 || $infos[0] < 8) {
                return null;
            }
            $type = str_replace('image/', '', $infos['mime']);
            if (!in_array($type, ['png', 'jpeg', 'gif', 'webp'])) {
                return null;
            }
            if (strlen($contenu) > 6000 && function_exists('imagecreatefromstring') && $source = @imagecreatefromstring($contenu)) {
                $petite = imagecreatetruecolor(64, 64);
                imagealphablending($petite, false);
                imagesavealpha($petite, true);
                imagefill($petite, 0, 0, imagecolorallocatealpha($petite, 0, 0, 0, 127));
                $rapport = 64 / max($infos[0], $infos[1]);
                $l = max(1, (int) round($infos[0] * $rapport));
                $h = max(1, (int) round($infos[1] * $rapport));
                imagecopyresampled($petite, $source, intdiv(64 - $l, 2), intdiv(64 - $h, 2), 0, 0, $l, $h, $infos[0], $infos[1]);
                ob_start();
                imagepng($petite);
                $contenu = ob_get_clean();
                $type = 'png';
            }
        } elseif (preg_match('/^\s*(<\?xml|<!--|<!DOCTYPE svg|<svg)/i', $contenu) && stripos($contenu, '<svg') !== false) {
            // Affiché dans une balise img : aucun script du fichier ne s'exécute
            $type = 'svg+xml';
        } else {
            return null;
        }

        return $contenu && strlen($contenu) <= self::TAILLE_GARDEE ? 'data:image/'.$type.';base64,'.base64_encode($contenu) : null;
    }

    /** Un fichier .ico contient souvent plusieurs tailles : seule la plus utile est gardée. */
    private function allegerIco($contenu)
    {
        $nombre = unpack('v', substr($contenu, 4, 2).'  ')[1];
        $choix = null;
        for ($i = 0; $i < min($nombre, 30); $i++) {
            $entree = substr($contenu, 6 + 16 * $i, 16);
            if (strlen($entree) < 16) {
                break;
            }
            $e = unpack('Clargeur/Chauteur/Ccouleurs/Czero/vplans/vbits/Vtaille/Vdebut', $entree);
            $largeur = $e['largeur'] ?: 256;
            $image = substr($contenu, $e['debut'], $e['taille']);
            if ($e['taille'] < 1 || strlen($image) != $e['taille']) {
                continue;
            }
            $note = ($largeur >= 48 ? $largeur - 48 : 1000 - $largeur) - min($e['bits'], 32) / 100;
            if (!$choix || $note < $choix[0]) {
                $choix = [$note, substr($entree, 0, 12), $image];
            }
        }

        return $choix ? pack('vvv', 0, 1, 1).$choix[1].pack('V', 22).$choix[2] : null;
    }
}
