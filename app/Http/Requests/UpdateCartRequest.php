<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCartRequest extends FormRequest
{
    /** The house rule in the terms: one rental lasts at most 14 days. */
    public const MAX_DAYS = 14;

    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'start' => 'required|date_format:Y-m-d|after_or_equal:today',
            'end' => ['required', 'date_format:Y-m-d', 'after_or_equal:start', function ($attribute, $value, $fail) {
                $start = strtotime((string) $this->string('start'));
                if ($start && strtotime((string) $value) >= strtotime('+'.self::MAX_DAYS.' days', $start)) {
                    $fail('Film można wypożyczyć najwyżej na '.self::MAX_DAYS.' dni.');
                }
            }],
        ];
    }

    public function messages()
    {
        return [
            'start.required' => 'Data rozpoczęcia jest wymagana.',
            'start.after_or_equal' => 'Wypożyczenie nie może zaczynać się w przeszłości.',
            'start.date_format' => 'Data rozpoczęcia musi być prawidłową datą.',
            'end.required' => 'Data zakończenia jest wymagana.',
            'end.date_format' => 'Data zakończenia musi być prawidłową datą.',
            'end.after_or_equal' => 'Data zakończenia nie może być wcześniejsza niż data rozpoczęcia.',
        ];
    }
}
