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
        $cle_enregistree = AssistantIa::cleEnregistree();
        $fournisseurs = AssistantIa::FOURNISSEURS;

        return view('themes.default1.admin.helpdesk.settings.assistant-ia', compact('reglages', 'cle_enregistree', 'fournisseurs'));
    }

    public function enregistrer(Request $request)
    {
        $modele = ['required', 'string', 'max:100', 'regex:#^[A-Za-z0-9._:/\-]+$#'];
        $donnees = $request->validate([
            'fournisseur'           => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys(AssistantIa::FOURNISSEURS))],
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
            'fournisseur.*' => 'Choisissez un fournisseur de la liste.',
            'cle_api.*'  => 'La clé saisie ne ressemble pas à une clé OpenAI.',
            'cle_scaleway.*' => 'La clé saisie ne ressemble pas à une clé Scaleway.',
            'modele.*'   => 'Le nom de chaque modèle est obligatoire et ne contient ni espace ni accent.',
            'modele_scaleway.*' => 'Le nom de chaque modèle est obligatoire et ne contient ni espace ni accent.',
            'modele_audio.*' => 'Le nom de chaque modèle est obligatoire et ne contient ni espace ni accent.',
            'modele_audio_scaleway.*' => 'Le nom de chaque modèle est obligatoire et ne contient ni espace ni accent.',
            'required'   => 'Chaque consigne doit être remplie.',
            'max'        => 'Une consigne ne peut pas dépasser 5000 caractères.',
        ]);
        foreach (['fournisseur', 'modele', 'modele_scaleway', 'modele_audio', 'modele_audio_scaleway', 'consigne_detail', 'consigne_reponse', 'consigne_suggestion'] as $nom) {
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

        return redirect()->route('assistant-ia')->with('success', "Réglages de l'assistance IA enregistrés.");
    }

    public function tester()
    {
        try {
            AssistantIa::demander('Réponds uniquement par le mot OK.', 'Test de connexion.', 0, 30);
        } catch (\RuntimeException $e) {
            return redirect()->route('assistant-ia')->with('fails', e($e->getMessage()));
        }

        return redirect()->route('assistant-ia')->with('success', "Connexion réussie : l'IA répond avec la clé et le modèle enregistrés.");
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
            return response()->json(['erreur' => 'Demande incomplète.'], 422);
        }
        if (mb_strlen($consigne) > 5000 || mb_strlen($texte) > 30000) {
            return response()->json(['erreur' => "Le texte est trop long pour l'assistance IA."], 422);
        }

        try {
            return response()->json(['texte' => AssistantIa::demander($consigne, $intros[$type].$texte)]);
        } catch (\RuntimeException $e) {
            return response()->json(['erreur' => $e->getMessage()], 502);
        }
    }
}
