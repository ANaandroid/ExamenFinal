<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $pet->name }} — {{ config('vetcare.clinic.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-indigo-50 font-sans text-gray-900 antialiased">
    <main class="mx-auto flex min-h-screen max-w-sm flex-col items-center justify-center px-4 py-10 text-center">
        @if ($pet->photo_url)
            <img src="{{ $pet->photo_url }}" alt="{{ $pet->name }}" class="h-40 w-40 rounded-full border-4 border-white object-cover shadow">
        @else
            <div class="flex h-40 w-40 items-center justify-center rounded-full bg-white text-7xl shadow">{{ $pet->species->emoji() }}</div>
        @endif

        <h1 class="mt-6 text-3xl font-bold">{{ $pet->name }}</h1>
        <p class="text-gray-600">{{ $pet->species->label() }}</p>

        <div class="mt-8 w-full rounded-lg bg-white p-6 shadow-sm">
            <p class="text-sm text-gray-600">¿Me encontraste? Por favor, avisa a mi familia:</p>
            <p class="mt-1 font-semibold">{{ $pet->client->first_name }}</p>
            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $pet->client->phone) }}"
               class="mt-4 inline-flex w-full items-center justify-center rounded-md bg-indigo-600 px-4 py-3 text-lg font-semibold text-white hover:bg-indigo-700">
                📞 {{ $pet->client->phone }}
            </a>
        </div>

        <p class="mt-8 text-xs text-gray-500">{{ config('vetcare.clinic.name') }} · Tel. {{ config('vetcare.clinic.phone') }}</p>
    </main>
</body>
</html>
