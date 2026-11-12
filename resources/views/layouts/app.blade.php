
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'GOTCHA!' }}</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">

    @livewireStyles

    <style>
        body {
            background-color: #101010;
            color: #fff;
            min-height: 100vh;
        }

        .navbar {
            background-color: #101010;
        }

        .navbar-brand {
            color: #e50914 !important;
            font-size: 1.6rem;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .nav-link {
            color: #ccc;
        }

        .nav-link:hover,
        .nav-link.active {
            color: #fff;
        }

        .form-control {
            background-color: #222;
            border-color: #444;
            color: #fff;
        }

        .form-control:focus {
            background-color: #222;
            color: #fff;
            border-color: #e50914;
            box-shadow: none;
        }

        footer {
            background-color: #080808;
            color: #888;
        }
    </style>
</head>

<body>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top border-bottom border-secondary">
        <div class="container-fluid px-lg-5">

            <a class="navbar-brand" href="{{ route('home') }}" wire:navigate>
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
                        <a class="nav-link" href="{{ route('home') }}" wire:navigate>
                            Home
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('explore') }}" wire:navigate>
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
                        class="form-control me-2"
                        placeholder="Search movies..."
                    >

                    <button class="btn btn-danger" type="submit">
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
            <h5 class="text-danger fw-bold">GOTCHA!</h5>
            <p class="mb-1">Your personal movie discovery platform.</p>
            <small>&copy; {{ date('Y') }} GOTCHA! </small>
        </div>
    </footer>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

    @livewireScripts

</body>
</html>