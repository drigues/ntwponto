<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Alterar password - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-screen flex items-center justify-center bg-gray-100">
    <div class="w-full max-w-md bg-white rounded-lg shadow-md p-8">
        <h1 class="text-2xl font-bold text-center mb-2">Alterar password</h1>
        <p class="text-gray-600 text-center mb-6">Tens de definir uma nova password antes de continuar.</p>

        @if ($errors->any())
            <div class="mb-4 p-3 bg-red-100 text-red-700 rounded" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('password.change.update') }}">
            @csrf

            <div class="mb-4">
                <x-password-input
                    name="current_password"
                    label="Password actual"
                    required
                    autocomplete="current-password"
                />
            </div>

            <div class="mb-4">
                <x-password-input
                    name="password"
                    label="Nova password"
                    help="Mínimo 8 caracteres, letras maiúsculas e minúsculas, e números."
                    required
                    autocomplete="new-password"
                />
            </div>

            <div class="mb-6">
                <x-password-input
                    name="password_confirmation"
                    label="Confirmar nova password"
                    required
                    autocomplete="new-password"
                />
            </div>

            <button
                type="submit"
                class="w-full py-2 px-4 bg-amber-600 text-white font-medium rounded-md hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2"
                style="min-height: 44px;"
            >
                Alterar password
            </button>

            <div class="mt-4 text-center">
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="text-sm text-gray-500 hover:underline">Sair</button>
                </form>
            </div>
        </form>
    </div>
</body>
</html>
