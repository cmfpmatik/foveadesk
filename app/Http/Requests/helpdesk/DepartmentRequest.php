<?php

namespace App\Http\Requests\helpdesk;

use App\Http\Requests\Request;

/**
 * DepartmentRequest.
 *
 * @author  Ladybird <info@ladybirdweb.com>
 */
class DepartmentRequest extends Request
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
            'template_set' => 'nullable|exists:template_sets,id',
            'name' => 'required|unique:department|max:30',
        ];
    }
}
