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
            if ($nom != 'cle_api') {
                $reglages[$nom] = AssistantIa::lire($nom);
            }
        }
        $cle_enregistree = AssistantIa::cleEnregistree();

        return view('themes.default1.admin.helpdesk.settings.assistant-ia', compact('reglages', 'cle_enregistree'));
    }

    public function enregistrer(Request $request)
    {
        $donnees = $request->validate([
            'cle_api'             => 'nullable|string|min:20|max:500|regex:/^\S+$/',
            'modele'              => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:\-]+$/'],
            'consigne_detail'     => 'required|string|max:5000',
            'consigne_reponse'    => 'required|string|max:5000',
            'consigne_suggestion' => 'required|string|max:5000',
        ], [
            'cle_api.*'  => 'La clé saisie ne ressemble pas à une clé OpenAI.',
            'modele.*'   => 'Le nom du modèle est obligatoire et ne contient ni espace ni accent.',
            'required'   => 'Chaque consigne doit être remplie.',
            'max'        => 'Une consigne ne peut pas dépasser 5000 caractères.',
        ]);
        foreach (['modele', 'consigne_detail', 'consigne_reponse', 'consigne_suggestion'] as $nom) {
            AssistantIa::ecrire($nom, $donnees[$nom]);
        }
        foreach (['suggestion_active', 'suggestion_brouillons'] as $nom) {
            AssistantIa::ecrire($nom, $request->input($nom) == '1' ? '1' : '0');
        }
        if (!empty($donnees['cle_api'])) {
            AssistantIa::enregistrerCle($donnees['cle_api']);
        } elseif ($request->input('supprimer_cle') == '1') {
            AssistantIa::enregistrerCle('');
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
