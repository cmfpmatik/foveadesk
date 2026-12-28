<?php

namespace App\Http\Controllers\Agent\kb;

use App\Http\Controllers\Controller;
use App\Model\kb\Lien;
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
        $lien = Lien::findOrFail($id);
        $rubriques = $this->rubriques();

        return view('themes.default1.agent.kb.liens.form', compact('lien', 'rubriques'));
    }

    public function update(Request $request, $id)
    {
        Lien::findOrFail($id)->update($this->valider($request));

        return redirect()->route('liens-utiles.index')->with('success', Lang::get('lang.lien_enregistre'));
    }

    public function destroy($id)
    {
        Lien::findOrFail($id)->delete();

        return redirect()->route('liens-utiles.index')->with('success', Lang::get('lang.lien_supprime'));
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
            'url'         => ['required', 'string', 'max:1000', 'url', 'regex:#^https?://#i'],
            'description' => 'nullable|string|max:500',
        ], [], [
            'rubrique' => Lang::get('lang.lien_rubrique'),
            'nom'      => Lang::get('lang.name'),
            'url'      => Lang::get('lang.lien_adresse'),
        ]);
    }
}
