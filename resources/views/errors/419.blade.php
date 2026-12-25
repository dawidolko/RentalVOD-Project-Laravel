@include('layouts.error-page', [
    'code' => 419,
    'heading' => 'Strona wygasła',
    'body' => 'Formularz był otwarty zbyt długo. Wróć do poprzedniej strony, odśwież ją i wyślij formularz jeszcze raz.',
    'exception' => $exception ?? null,
])
