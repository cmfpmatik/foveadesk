<?php

namespace App\Http\Requests\helpdesk;

use App\Http\Requests\Request;

/**
 * CompanyRequest.
 *
 * @author  Ladybird <info@ladybirdweb.com>
 */
class CompanyRequest extends Request
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'company_name' => 'required|max:50',
            'website'      => 'url',
            'phone'        => 'numeric',
            'logo'         => 'image',

            'couleur_principale' => ['nullable', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'couleur_secondaire' => ['nullable', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'couleur_menu'       => ['nullable', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
        ];
    }

    /** Un champ de couleur vidé revient à la couleur d'origine. */
    protected function prepareForValidation()
    {
        foreach (['couleur_principale', 'couleur_secondaire', 'couleur_menu'] as $champ) {
            if ($this->has($champ)) {
                $this->merge([$champ => trim((string) $this->input($champ)) ?: null]);
            }
        }
    }

    public function messages()
    {
        $couleur = __('A color is written with # and six characters, for example #009aba.');

        return [
            'couleur_principale.regex' => $couleur,
            'couleur_secondaire.regex' => $couleur,
            'couleur_menu.regex'       => $couleur,
        ];
    }
}
