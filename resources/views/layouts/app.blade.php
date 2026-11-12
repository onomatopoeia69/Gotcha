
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

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top border-bottom border-secondary">
        <div class="container-fluid px-lg-5">

            <a class="navbar-brand" id="title" href="{{ route('home') }}" wire:navigate>
            GOTCHA!
            </a>

            <button class="navbar-toggler" type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#mainNavbar">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">

                <ul class="navbar-nav me-auto ms-lg-4 gap-lg-3">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('home') }}" wire:current.exact="font-bold text-warning" wire:navigate>
                            Home
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('explore') }}" wire:current.exact="font-bold text-warning" wire:navigate>
                            Explore
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="#">
                            Movies
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="#">
                            TV Shows
                        </a>
                    </li>
                </ul>

                <form class="d-flex mt-3 mt-lg-0" role="search"
                      action="{{ route('explore') }}" method="GET">
                    <input
                        type="search"
                        name="search"
                        class="form-control text-warning me-2"
                        placeholder="Search movies..."
                    >

                    <button class="btn btn-warning" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                </form>

            </div>
        </div>
    </nav>

   
    <main class="container-fluid px-lg-5 py-4">

        {{ $slot }}

    </main>


    <footer class="mt-5 py-4 border-top border-secondary">
        <div class="container text-center">
            <h5 class="text-warning fw-bold">GOTCHA!</h5>
            <p class="mb-1">Your personal movie discovery platform.</p>
            <small>&copy; {{ date('Y') }} GOTCHA! </small>
        </div>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://vjs.zencdn.net/8.10.0/video.min.js"></script>
    <script src="{{ asset('/js/app.js') }}"></script>       
   
    

</body>
</html>