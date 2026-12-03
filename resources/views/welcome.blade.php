<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('logoIcon.png') }}" type="image/x-icon">
    <title>CAM Mostaganem | Portail de gestion</title>

    {{-- Police : Inter --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="overflow-x-hidden bg-white font-['Inter',ui-sans-serif,system-ui,sans-serif] text-[#0F172A] antialiased">

    @php
        /*
        * Modules présentés dans le panneau bleu.
        * Icônes : SVG inline, trait 1,8 px, bouts arrondis (style Lucide).
        */
        $modules = [
            [
                'titre' => 'Gestion RH',
                'description' => 'Personnel et ressources humaines',
                'icone' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
            ],
            [
                'titre' => 'Ressources Matérielles',
                'description' => 'Gestion des moyens matériels (RM)',
                'icone' => '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/>',
            ],
            [
                'titre' => 'Documents',
                'description' => 'Gestion des documents',
                'icone' => '<path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5Z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/>',
            ],
            [
                'titre' => 'Stock',
                'description' => 'Suivi des stocks',
                'icone' => '<path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
            ],
        ];
    @endphp

    <div class="grid min-h-screen grid-cols-1 lg:grid-cols-[43%_1fr] lg:grid-rows-[1fr_auto]">

        {{-- ============================ PANNEAU GAUCHE : CONNEXION ============================ --}}
        <main class="flex flex-col items-center justify-center bg-white px-6 py-10 text-center lg:col-start-1 lg:row-start-1 lg:px-12 lg:py-12">

            <header class="flex w-full flex-col items-center">
                {{-- Logo --}}
                <img src="{{ asset('images/logo-cam.png') }}"
                    alt="Logo de la Chambre d'Artisanat et des Métiers de Mostaganem"
                    class="h-auto w-45 lg:w-65">

                {{-- Titre principal (unique h1) --}}
                <h1 class="mt-8 text-[22px] font-bold leading-tight tracking-tight text-[#0F172A] lg:text-[28px]">
                    Chambre d'Artisanat et des Métiers de Mostaganem
                </h1>

                <p class="mt-4 text-base text-[#0F172A]/68">
                    Bienvenue sur votre portail. Connectez-vous pour accéder à votre espace.
                </p>
            </header>

            <section class="mt-10 flex w-full flex-col items-center" aria-label="Connexion">
                <a href="{{ route('filament.rh.auth.login') }}"
                class="inline-flex w-full max-w-sm items-center justify-center gap-3 rounded-[10px] bg-[#1D4ED8] px-7 py-4 text-base font-semibold text-white transition duration-200 ease-out hover:bg-[#1E40AF] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1D4ED8] focus-visible:ring-offset-2">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                        class="h-5 w-5 shrink-0" aria-hidden="true">
                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                        <path d="m10 17 5-5-5-5"/>
                        <path d="M15 12H3"/>
                    </svg>
                    Se connecter à mon compte
                </a>

                <p class="mt-6 text-sm text-[#0F172A]/68">
                    Pas de compte ou un problème de connexion ?
                    <a href="mostacam@gmail.com"
                    class="rounded font-medium text-[#1D4ED8] underline underline-offset-2 transition-colors hover:text-[#1E40AF] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1D4ED8] focus-visible:ring-offset-2">
                        Contacter le support IT
                    </a>
                </p>
            </section>
        </main>

        {{-- ============================ PANNEAU DROIT : PRÉSENTATION ============================ --}}
        <aside class="flex flex-col bg-[linear-gradient(135deg,#1D4ED8,#1E3A8A)] px-6 py-10 text-white lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:px-12 lg:py-12 xl:px-22.5"
            aria-labelledby="titre-systeme">

            <div class="flex flex-1 flex-col justify-center">
                <h2 id="titre-systeme" class="text-[26px] font-bold leading-tight text-white lg:text-[38px]">
                    Système de gestion d'entreprise
                </h2>
                <p class="mt-3 text-base text-white/88 lg:text-[17px]">
                    Quatre modules réunis sur un même portail.
                </p>

                <ul class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ($modules as $module)
                        <li class="flex h-full items-center gap-4 rounded-[14px] border border-white/24 bg-white/10 p-4 sm:flex-col sm:items-start sm:gap-0 sm:p-6">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[10px] bg-white text-[#1D4ED8]">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                    class="h-6 w-6" aria-hidden="true">{!! $module['icone'] !!}</svg>
                            </span>
                            <div class="min-w-0 sm:mt-4">
                                <h3 class="text-[17px] font-semibold text-white">{{ $module['titre'] }}</h3>
                                <p class="mt-1 text-sm text-white/88">{{ $module['description'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>

            <hr class="mb-6 mt-10 border-0 border-t border-white/24">

            <footer class="flex items-end justify-between gap-4">
                <div class="flex flex-col">
                    <p class="text-sm font-medium text-white">Développé par Mohammed Touati Sabour</p>
                    <p class="mt-1 text-[13px] text-white/88">Ingénieur informaticien</p>
                </div>
                <a href="https://mohammedtouati.vercel.app/" target="_blank" rel="noopener noreferrer"
                class="shrink-0 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#1E3A8A]">
                    <img src="{{ asset('images/qr-portfolio.svg') }}"
                        alt="Code QR vers le portfolio de Mohammed Touati Sabour"
                        class="h-22 w-22 rounded-lg bg-white p-1.5">
                </a>
            </footer>
        </aside>

        {{-- ============================ PIED DE PAGE ============================ --}}
        <footer class="bg-white px-6 py-6 text-center text-[13px] text-[#0F172A]/68 lg:col-start-1 lg:row-start-2 lg:py-8">
            &copy; 2026 CAM Mostaganem. Tous droits réservés.
        </footer>
    </div>
</body>
</html>