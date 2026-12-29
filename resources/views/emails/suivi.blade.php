<?php
/* Mail simple : titre, texte, détails et bouton, aux couleurs de l'entreprise. */
$couleur = App\Services\Charte::valide(App\Model\helpdesk\Settings\Company::where('id', 1)->value('couleur_principale'));
$couleur = $couleur ? App\Services\Charte::lisible($couleur) : '#337ab7';
$entreprise = App\Model\helpdesk\Settings\Company::where('id', 1)->value('company_name');
$logo = config('foveadesk.logo_mail');
?>
<div style="background-color:#f4f6f9;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;">
<div style="max-width:600px;margin:0 auto;background-color:#ffffff;border-top:4px solid {{ $couleur }};padding:24px;color:#333333;font-size:15px;line-height:1.5;">
@if($logo && is_file(public_path($logo)))
<p style="margin:0 0 20px;"><img src="{{ rtrim(config('app.url'), '/').'/'.$logo }}" alt="{{ $entreprise }}" style="max-width:180px;max-height:70px;"></p>
@endif
<h1 style="margin:0 0 16px;font-size:20px;color:{{ $couleur }};">{{ $titre }}</h1>
@foreach($paragraphes as $paragraphe)
<p style="margin:0 0 14px;">{{ $paragraphe }}</p>
@endforeach
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 20px;font-size:15px;">
@foreach($details as $nom => $valeur)
<tr><td style="padding:4px 16px 4px 0;color:#666666;vertical-align:top;">{{ $nom }}</td><td style="padding:4px 0;"><strong>{{ $valeur }}</strong></td></tr>
@endforeach
</table>
<p style="margin:0 0 20px;"><a href="{{ $lien }}" style="display:inline-block;padding:10px 20px;background-color:{{ $couleur }};color:#ffffff;text-decoration:none;border-radius:4px;">{{ $bouton }}</a></p>
<p style="margin:0;color:#666666;font-size:13px;">{{ $pied }}</p>
@if($entreprise)
<p style="margin:14px 0 0;color:#666666;font-size:13px;">{{ $entreprise }}</p>
@endif
</div>
</div>
