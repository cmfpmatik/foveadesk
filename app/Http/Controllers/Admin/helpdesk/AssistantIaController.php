<?php

namespace App\Http\Controllers\Admin\helpdesk;

use App\Http\Controllers\Controller;
use App\Services\AssistantIa;
use Illuminate\Http\Request;

/**
 * Réglages de l'assistance IA (administrateurs) et amélioration de texte (agents).
 */
class AssistantIaController extends Controller
{
    public function reglages()
    {
        $reglages = [];
        foreach (array_keys(AssistantIa::DEFAUTS) as $nom) {
            if (strpos($nom, 'cle_') !== 0) {
                $reglages[$nom] = AssistantIa::lire($nom);
            }
        }
        $reglages['fournisseur'] = AssistantIa::choisi();
        $reglages['fournisseur_audio'] = AssistantIa::choisi('audio');
        $fournisseurs = AssistantIa::FOURNISSEURS;

        return view('themes.default1.admin.helpdesk.settings.assistant-ia', compact('reglages', 'fournisseurs'));
    }

    public function enregistrer(Request $request)
    {
        $fournisseur = ['required', 'string', \Illuminate\Validation\Rule::in(array_keys(AssistantIa::FOURNISSEURS))];
        $modele = ['required', 'string', 'max:100', 'regex:#^[A-Za-z0-9._:/\-]+$#'];
        $donnees = $request->validate([
            'fournisseur'           => $fournisseur,
            'fournisseur_audio'     => $fournisseur,
            'cle_api'               => 'nullable|string|min:20|max:500|regex:/^\S+$/',
            'cle_scaleway'          => 'nullable|string|min:20|max:500|regex:/^\S+$/',
            'modele'                => $modele,
            'modele_scaleway'       => $modele,
            'modele_audio'          => $modele,
            'modele_audio_scaleway' => $modele,
            'consigne_detail'     => 'required|string|max:5000',
            'consigne_reponse'    => 'required|string|max:5000',
            'consigne_suggestion' => 'required|string|max:5000',
        ], [
            'fournisseur.*' => __('Choose a provider from the list.'),
            'fournisseur_audio.*' => __('Choose a provider from the list.'),
            'cle_api.*'  => __('The key entered does not look like an OpenAI key.'),
            'cle_scaleway.*' => __('The key entered does not look like a Scaleway key.'),
            'modele.*'   => __('Each model name is required and contains no spaces or accents.'),
            'modele_scaleway.*' => __('Each model name is required and contains no spaces or accents.'),
            'modele_audio.*' => __('Each model name is required and contains no spaces or accents.'),
            'modele_audio_scaleway.*' => __('Each model name is required and contains no spaces or accents.'),
            'required'   => __('Each instruction must be filled in.'),
            'max'        => __('An instruction cannot exceed 5000 characters.'),
        ]);
        foreach (['fournisseur', 'fournisseur_audio', 'modele', 'modele_scaleway', 'modele_audio', 'modele_audio_scaleway', 'consigne_detail', 'consigne_reponse', 'consigne_suggestion'] as $nom) {
            AssistantIa::ecrire($nom, $donnees[$nom]);
        }
        foreach (['suggestion_active', 'suggestion_brouillons'] as $nom) {
            AssistantIa::ecrire($nom, $request->input($nom) == '1' ? '1' : '0');
        }
        foreach (AssistantIa::FOURNISSEURS as $code => $fournisseur) {
            if (!empty($donnees[$fournisseur['cle']])) {
                AssistantIa::enregistrerCle($donnees[$fournisseur['cle']], $code);
            } elseif ($request->input('supprimer_'.$fournisseur['cle']) == '1') {
                AssistantIa::enregistrerCle('', $code);
            }
        }

        return redirect()->route('assistant-ia')->with('success', __('AI assistance settings saved.'));
    }

    public function tester(Request $request)
    {
        $usage = $request->input('usage') == 'audio' ? 'audio' : 'texte';

        try {
            if ($usage == 'audio') {
                // Une seconde de silence, en WAV mono 16 kHz.
                AssistantIa::transcrire('RIFF'.pack('V', 32036).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 16000, 32000, 2, 16).'data'.pack('V', 32000).str_repeat("\0", 32000), 30);
            } else {
                AssistantIa::demander('Réponds uniquement par le mot OK.', 'Test de connexion.', 0, 30);
            }
        } catch (\RuntimeException $e) {
            return redirect()->route('assistant-ia')->with('fails', e($e->getMessage()));
        }

        return redirect()->route('assistant-ia')->with('success', __($usage == 'audio' ? 'Audio: connection successful, :provider answers with the saved key and model.' : 'Texts: connection successful, :provider answers with the saved key and model.', ['provider' => AssistantIa::fournisseur($usage)]));
    }

    /** Liste des modèles utilisables avec la clé enregistrée d'un fournisseur. */
    public function modeles($code)
    {
        if (!isset(AssistantIa::FOURNISSEURS[$code])) {
            return response()->json(['erreur' => __('Unknown provider.')], 404);
        }

        try {
            return response()->json(AssistantIa::modeles($code));
        } catch (\RuntimeException $e) {
            return response()->json(['erreur' => $e->getMessage()], 502);
        }
    }

    public function ameliorer(Request $request)
    {
        $intros = [
            'detail'  => 'Améliore SEULEMENT ce texte en gardant exactement les mêmes informations et le même niveau de détail. Ne génère pas de contenu supplémentaire : ',
            'reponse' => "Voici ma réponse à un ticket de support, améliore-la tout en gardant toutes les informations techniques:\n\n",
        ];
        $type = $request->input('type');
        $consigne = trim((string) $request->input('consigne'));
        $texte = trim((string) $request->input('texte'));
        if (!is_string($type) || !isset($intros[$type]) || $consigne === '' || $texte === '') {
            return response()->json(['erreur' => __('Incomplete request.')], 422);
        }
        if (mb_strlen($consigne) > 5000 || mb_strlen($texte) > 30000) {
            return response()->json(['erreur' => __('The text is too long for the AI assistance.')], 422);
        }

        try {
            return response()->json(['texte' => AssistantIa::demander($consigne, $intros[$type].$texte)]);
        } catch (\RuntimeException $e) {
            return response()->json(['erreur' => $e->getMessage()], 502);
        }
    }
}
