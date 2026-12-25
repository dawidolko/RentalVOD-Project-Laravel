@include('layouts.error-page', [
    'code' => 429,
    'heading' => 'Za dużo prób',
    'body' => 'Odczekaj minutę i spróbuj ponownie.',
    'exception' => $exception ?? null,
])
