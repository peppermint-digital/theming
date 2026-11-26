<?php

namespace Peppermint\Theming\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Peppermint\Theming\Steckplaetze;

/**
 * Vorgabe-Theme fuer alle. Das Recht prueft die Route des Produkts
 * (Manager: `recht:manage system settings`, AI Brain: nur Admin); hier nur,
 * dass der Steckplatz belegt ist — eine Vorgabe auf einen leeren fiele
 * ohnehin auf `standard` zurueck, waere aber in der Oberflaeche als gewaehlt
 * zu sehen.
 */
class ThemeVorgabeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'theme' => ['required', 'string', Rule::in(array_keys(Steckplaetze::belegt()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'theme.in' => 'Dieses Theme ist nicht eingespielt.',
        ];
    }
}
