<?php /* Le logo est joint au mail : les messageries n'affichent ni les images encodées ni, souvent, les images distantes. */
$logo = rtrim(config('app.url'), '/').'/'.config('foveadesk.logo_mail');
$fichier = public_path(config('foveadesk.logo_mail'));
if (is_string($data) && strpos($data, $logo) !== false && isset($message) && is_file($fichier)) {
    $data = str_replace($logo, $message->embed($fichier), $data);
} ?>{!! $data !!}