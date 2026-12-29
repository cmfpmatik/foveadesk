<?php

namespace App\Http\Controllers\Agent\kb;

use App\Http\Controllers\Controller;
use App\Model\kb\Lien;
use App\Services\IconeSite;
use Illuminate\Http\Request;
use Lang;

/** Liens utiles de l'équipe, classés par rubrique. */
class LienController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role.agent');
    }

    public function index()
    {
        $liens = Lien::orderBy('nom')->get()->groupBy('rubrique');
        $rubriques = $this->rubriques();

        return view('themes.default1.agent.kb.liens.index', compact('liens', 'rubriques'));
    }

    public function create(Request $request)
    {
        $lien = new Lien(['rubrique' => is_string($request->query('rubrique')) ? $request->query('rubrique') : '']);
        $rubriques = $this->rubriques();

        return view('themes.default1.agent.kb.liens.form', compact('lien', 'rubriques'));
    }

    public function store(Request $request)
    {
        Lien::create($this->valider($request));

        return redirect()->route('liens-utiles.index')->with('success', Lang::get('lang.lien_enregistre'));
    }

    public function edit($id)
    {
        if (!$lien = Lien::find($id)) {
            return $this->absent();
        }
        $rubriques = $this->rubriques();

        return view('themes.default1.agent.kb.liens.form', compact('lien', 'rubriques'));
    }

    public function update(Request $request, $id)
    {
        if (!$lien = Lien::find($id)) {
            return $this->absent();
        }
        $lien->update($this->valider($request));

        return redirect()->route('liens-utiles.index')->with('success', Lang::get('lang.lien_enregistre'));
    }

    public function destroy($id)
    {
        if (!$lien = Lien::find($id)) {
            return $this->absent();
        }
        $lien->delete();

        return redirect()->route('liens-utiles.index')->with('success', Lang::get('lang.lien_supprime'));
    }

    /** Cherche l'icône du site et la garde, à la demande de la page. */
    public function icone($id)
    {
        if (!$lien = Lien::find($id)) {
            return response()->json(['icone' => null], 404);
        }
        if ($lien->icone_a_chercher) {
            $icone = (new IconeSite())->chercher($lien->url) ?: $lien->icone;
            // Sans effet si l'adresse a changé pendant la recherche
            Lien::where('id', $lien->id)->where('url', $lien->url)->toBase()->update(['icone' => $icone, 'icone_le' => now()]);
            $lien->icone = $icone;
        }

        return response()->json(['icone' => $lien->icone]);
    }

    /** Lien supprimé entre-temps par un collègue. */
    private function absent()
    {
        return redirect()->route('liens-utiles.index')->with('fails', Lang::get('lang.lien_absent'));
    }

    /** Rubriques proposées d'office, puis celles ajoutées par l'équipe. */
    private function rubriques()
    {
        return collect([
            Lang::get('lang.liens_consoles'),
            Lang::get('lang.liens_externes'),
            Lang::get('lang.liens_autres'),
        ])->concat(Lien::orderBy('rubrique')->distinct()->pluck('rubrique'))->unique()->values();
    }

    private function valider(Request $request)
    {
        $url = $request->input('url');
        if (is_string($url) && trim($url) !== '' && strpos($url, '://') === false) {
            $request->merge(['url' => 'https://'.trim($url)]);
        }

        return $request->validate([
            'rubrique'    => 'required|string|max:100',
            'nom'         => 'required|string|max:150',
            // Seules les adresses web : pas de javascript: ni de file:
            'url'         => ['required', 'string', 'max:1000', 'bail', 'url', 'regex:#^https?://#i'],
            'description' => 'nullable|string|max:500',
        ], [
            'url.url'   => Lang::get('lang.lien_adresse_invalide'),
            'url.regex' => Lang::get('lang.lien_adresse_invalide'),
        ], [
            'rubrique' => Lang::get('lang.lien_rubrique'),
            'nom'      => Lang::get('lang.name'),
            'url'      => Lang::get('lang.lien_adresse'),
        ]);
    }
}
