<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Réservations - Hôtel La Source d'Adzopé</title>
    
    <!-- Styles Tailwind & Application -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased">

    <!-- Topbar & Sidebar (Intégrez vos composants existants ici) -->
    @include('components.sidebar')
    <!-- Insérez votre Topbar si elle n'est pas déjà incluse dans votre layout -->
    
    <!-- Contenu Principal connecté au composant Livewire -->
    <main>
        <livewire:reservation-manager />
    </main>

    @livewireScripts
</body>
</html>