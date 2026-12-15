<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EntryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $entry = $this->route('entry'); // Replace with your route parameter name
        $entryId = $entry instanceof \App\Models\Entry
            ? $entry->getKey()
            : $entry;

        $uniqueRule = Rule::unique('entries', 'mode_of_payment')
            ->where(fn ($query) => $query->where('stage', $this->input('stage')));

        if ($entryId !== null) {
            $uniqueRule->ignore($entryId);
        }

        return [
            'stage' => ['required', 'string', 'max:255'],
            'mode_of_payment' => [
                'required',
                'string',
                'max:255',
                $uniqueRule,
            ],
            'account_titles' => ['required', 'array', 'min:1'],
        ];
    }
}
