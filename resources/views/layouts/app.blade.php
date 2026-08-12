<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>La Source d'Adzopé — Dashboard</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-bg-base text-content-primary font-sans antialiased min-h-screen">

    <div class="flex">
        <x-sidebar />

        <div class="flex-1 flex flex-col min-w-0">
            <x-topbar />

            <main class="pt-24 px-8 pb-8 min-h-screen bg-bg-app">
                @yield('content')
            </main>
        </div>
    </div>

</body>
</html>