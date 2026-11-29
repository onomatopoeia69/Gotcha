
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
</head>

<body>

    <!-- navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark gotcha-navbar sticky-top">
        <div class="container-fluid px-3 px-md-4 px-lg-5">

            {{-- logo --}}
            <a class="navbar-brand gotcha-logo" id="title"
               href="{{ route('home') }}"
               wire:navigate>
                GOTCHA!
            </a>

            {{-- mobile toggle --}}
            <button class="navbar-toggler"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#mainNavbar"
                    aria-controls="mainNavbar"
                    aria-expanded="false"
                    aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- navigation -->
            <div class="collapse navbar-collapse" id="mainNavbar">

                <ul class="navbar-nav me-auto ms-lg-4 gap-lg-2">

                    <li class="nav-item">
                        <a class="nav-link gotcha-nav-link"
                           href="{{ route('home') }}"
                           wire:current.exact="active"
                           wire:navigate>
                            <i class="bi bi-house-door me-1"></i>
                            Home
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link gotcha-nav-link"
                           href="{{ route('explore') }}"
                           wire:current.exact="active"
                           wire:navigate>
                            <i class="bi bi-compass me-1"></i>
                            Explore
                        </a>
                    </li>

                </ul>

                <!--search-->
                <div class="gotcha-search-wrapper" >
                    @livewire('global-search')
                </div>

             
              
          
              

            </div>
        </div>
    </nav>


    <!-- MAIN CONTENT -->
    <main class="gotcha-main">
        {{ $slot }}
    </main>


    <!-- FOOTER -->
    <footer class="mt-2">
        <div class="container text-center">
            <div class="gotcha-footer-logo">GOTCHA!</div>
            <p class="footer-description">Your personal movie discovery platform.</p>
            <div class="footer-divider"></div>
            <small class="footer-copyright"> &copy; {{ date('Y') }} GOTCHA! All rights reserved.
            </small>
        </div>
    </footer>


    <!-- SCRIPTS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://vjs.zencdn.net/8.10.0/video.min.js"></script>
    <script src="{{ asset('/js/app.js') }}"></script>

</body>
</html>