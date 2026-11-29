<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'GOTCHA!' }}</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://vjs.zencdn.net/8.10.0/video-js.css" rel="stylesheet" />
    <link href="https://unpkg.com/@videojs/themes@1/dist/city/index.css" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('/css/styles.css') }}">

    <style>
        #gotchaPageLoader {
            position: fixed;
            inset: 0;
            width: 100vw;
            height: 100vh;
            height: 100dvh;
            z-index: 9999;
            background-color: #222222;
            transition: opacity 0.25s ease, visibility 0.25s ease;
        }

        #gotchaPageLoader.is-hidden {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }
    </style>
</head>

<body>

    <div
        id="gotchaPageLoader"
        wire:loading.class.remove="is-hidden"
        wire:target="login,loginAsGuest"
        class="d-flex flex-column justify-content-center align-items-center text-center px-3"
    >
        <div class="spinner-border text-warning" style="width: 3.25rem; height: 3.25rem; border-width: 0.3rem;" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
        <div class="fw-bold text-white mt-3 tracking-tight">GOTCHA!</div>
        <small class="text-secondary mt-1">Loading...</small>
    </div>

    <!-- navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark gotcha-navbar sticky-top">
        <div class="d-flex justify-content-center container-fluid px-3 px-md-4 px-lg-5">

            {{-- logo --}}
            <a class="navbar-brand gotcha-logo" id="title"
               href="{{ route('landing') }}"
               wire:navigate>
                GOTCHA!
            </a>

        </div>
    </nav>

    <!-- MAIN CONTENT -->
    <main class="gotcha-main">
        {{ $slot }}
    </main>

    <!-- SCRIPTS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://vjs.zencdn.net/8.10.0/video.min.js"></script>
    <script src="{{ asset('/js/app.js') }}"></script>

    <script>
        (() => {
            const getLoader = () => document.getElementById('gotchaPageLoader');

            const showLoader = () => {
                const loader = getLoader();
                if (loader) loader.classList.remove('is-hidden');
            };

            const hideLoader = () => {
                const loader = getLoader();
                if (loader) loader.classList.add('is-hidden');
            };

            if (document.readyState === 'complete') {
                hideLoader();
            } else {
                window.addEventListener('load', hideLoader, { once: true });
            }

            document.addEventListener('livewire:navigating', showLoader);
            document.addEventListener('livewire:navigated', hideLoader);
            window.addEventListener('pageshow', hideLoader);

            // Safety fallback so a slow or blocked CDN never traps the user
            setTimeout(hideLoader, 4000);
        })();
    </script>

</body>
</html>