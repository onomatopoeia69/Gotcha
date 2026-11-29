<?php

use Livewire\Attributes\Layout;
use Livewire\Component;
use Illuminate\Support\Facades\Http;

new #[Layout('layouts::app')]
class extends Component {
    public $trendingMovies = [];
    public $topRatedMovies = [];
    public $popularMovies = [];
    public $popularTvShows = [];

    public bool $loadedPopularTv = false;
    public bool $loadedPopular = false;
    public bool $loadedTopRated = false;
    

    

    public function mount()
    {
        $this->trendingMovies = $this->fetchMovies('/trending/movie/day');
        $this->popularMovies = $this->fetchMovies('/movie/popular');
        $this->topRatedMovies = $this->fetchMovies('/movie/top_rated');
        // $this->upcomingMovies = $this->fetchMovies('/movie/upcoming');
        // $this->nowPlayingMovies = $this->fetchMovies('/movie/now_playing');
        $this->popularTvShows = $this->fetchMovies('/tv/popular');
    }

    public function loadPopularMovies(): void
    {
        if ($this->loadedPopular) {
            return;
        }

        $this->popularMovies = $this->fetchMovies('/movie/popular');
        $this->loadedPopular = true;
    }

    public function loadTopRatedMovies(): void
    {
        if ($this->loadedTopRated) {
            return;
        }

        $this->topRatedMovies = $this->fetchMovies('/movie/top_rated');
        $this->loadedTopRated = true;
    }


    public function loadPopularTvShows(): void
    {
        if ($this->loadedPopularTv) {
            return;
        }

        $this->popularTvShows = $this->fetchMovies('/tv/popular');
        $this->loadedPopularTv = true;
    }

    protected function fetchMovies(string $endpoint, int $limit = 6): array
    {
         return Cache::remember("tmdb_{$endpoint}", 1800, function () use ($endpoint, $limit) {

            $response = Http::withToken(config('services.tmdb.token'))
                ->get("https://api.themoviedb.org/3{$endpoint}");

            if (!$response->successful()) {
                return [];
            }

            return array_slice($response->json('results') ?? [], 0, $limit);
        });
    }

      public function logout(): void
    {
        Auth::logout();

        session()->forget(['is_guest', 'guest_name', 'preferred_activities']);
        session()->invalidate();
        session()->regenerateToken();

        $this->redirect(route('landing'), navigate: true);
    }
};
?>

<div class="p-5">

       <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-4 mb-4 border-bottom border-secondary border-opacity-25">
    
    <span class="badge rounded-pill text-bg-warning text-dark fw-semibold px-3 py-2">
        <i class="bi bi-person-fill me-1"></i> Guest / Member
    </span>

    
    <a href="{{ route('poison') }}" wire:navigate class="btn btn-outline-warning btn-sm rounded-3 px-3 fw-semibold">
        <i class="bi bi-grid-fill me-1"></i> Pick a Media
    </a>

   
    <button
        type="button"
        wire:click="logout"
        wire:loading.attr="disabled"
        class="btn btn-outline-secondary btn-sm rounded-3 px-3 text-light"
    >
        <span wire:loading.remove wire:target="logout">
            <i class="bi bi-box-arrow-right me-1"></i> Log out
        </span>
        <span wire:loading wire:target="logout">
            Logging out...
        </span>
    </button>
        </div>


    {{-- trending carousel --}}
    <section class="mb-5">
        @if(count($trendingMovies) > 0)
            <div id="trendingCarousel" class="carousel slide shadow-lg rounded-4 overflow-hidden border border-secondary" data-bs-ride="carousel">
                <div class="carousel-indicators">
                    @foreach($trendingMovies as $index => $movie)
                        <button type="button" data-bs-target="#trendingCarousel" data-bs-slide-to="{{ $index }}" class="{{ $index === 0 ? 'active' : '' }}"></button>
                    @endforeach
                </div>

                <div class="carousel-inner">
                    @foreach($trendingMovies as $index => $movie)
                      <div class="carousel-item {{ $index === 0 ? 'active' : '' }}" data-bs-interval="5000">
                        <div class="position-relative" style="height: 450px;">

                            @if(!empty($movie['backdrop_path']))
                                <img src="https://image.tmdb.org/t/p/original{{ $movie['backdrop_path'] }}" 
                                    class="d-block w-100 h-100 object-fit-cover" alt="{{ $movie['title'] ?? $movie['name'] }}">
                            @else
                                <div class="bg-secondary w-100 h-100 d-flex align-items-center justify-content-center text-white">No Image Available</div>
                            @endif

                            <div class="position-absolute bottom-0 start-0 end-0 p-4 p-lg-5" style="background: linear-gradient(to top, rgba(0,0,0,0.9), transparent);">
                                
                              
                                <h2 class="fw-bold display-6 mb-2">
                                    <a href="{{ route('movie.show', $movie['id']) }}" wire:navigate class="text-white text-decoration-none stretched-link">
                                        {{ $movie['title'] ?? $movie['name'] }}
                                    </a>
                                </h2>
                                
                                <!-- Metadata -->
                                <div class="d-flex align-items-center gap-3 mb-2 text-secondary small fw-semibold">
                                    <span>
                                        <i class="bi bi-calendar-event me-1 text-warning"></i> 
                                        {{ Str::substr($movie['release_date'] ?? $movie['first_air_date'] ?? 'N/A', 0, 4) }}
                                    </span>
                                    
                                    <span>•</span>
                                    
                                    <span class="text-warning">
                                        <i class="bi bi-star-fill me-1"></i> 
                                        {{ number_format($movie['vote_average'] ?? 0, 1) }} / 10
                                    </span>
                                </div>

                                <p class="text-secondary d-none d-md-block col-lg-8 mb-3 text-truncate-2">
                                    {{ $movie['overview'] }}
                                </p>

                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                <button class="carousel-control-prev" type="button" data-bs-target="#trendingCarousel" data-bs-slide="prev">
                    <span class="btn bg-dark bg-opacity-25 border border-white border-opacity-25 rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 45px; height: 45px;">
                        <i class="bi bi-chevron-left fs-5"></i>
                    </span>
                </button>

                <button class="carousel-control-next" type="button" data-bs-target="#trendingCarousel" data-bs-slide="next">
                    <span class="btn bg-dark bg-opacity-25 border border-white border-opacity-25 rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 45px; height: 45px;">
                        <i class="bi bi-chevron-right fs-5"></i>
                    </span>
                </button>

           
            </div>
        @else
            <div class="text-secondary p-5 text-center bg-dark rounded-4 border border-secondary">
                <div class="spinner-border text-warning mb-2" role="status"></div>
                <p>Loading trending movies...</p>
            </div>
        @endif
    </section>

    {{-- trending --}}
    <section class="mt-5">
         <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold text-white m-0">
                <i class="bi bi-film text-warning me-2"></i> Trending Today
            </h3>
            <a href="{{ route('explore') }}" wire:navigate class="text-warning text-decoration-none small fw-bold">
                View All <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="row row-cols-1 row-cols-md-3 row-cols-lg-6 g-4">
           
        @foreach($trendingMovies as $movie)
            <div class="col">
                <a href="{{ route('movie.show', $movie['id']) }}"
                wire:navigate
                class="text-decoration-none">

                    <div class="card bg-dark text-white border-secondary h-100 shadow-sm rounded-3 overflow-hidden hover-card">

                        @if(!empty($movie['poster_path']))
                            <img
                                src="https://image.tmdb.org/t/p/w500{{ $movie['poster_path'] }}"
                                class="card-img-top"
                                alt="{{ $movie['title'] ?? $movie['name'] }}"
                                style="height: 280px; object-fit: cover;"
                            >
                        @else
                            <div class="bg-secondary text-center d-flex align-items-center justify-content-center"
                                style="height: 280px;">
                                No Poster
                            </div>
                        @endif

                        <div class="card-body p-3 d-flex flex-column justify-content-between">

                            <h6 class="card-title text-white text-truncate fw-bold mb-1">
                                {{ $movie['title'] ?? $movie['name'] }}
                            </h6>

                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <small class="text-warning">
                                    <i class="bi bi-star-fill"></i>
                                    {{ number_format($movie['vote_average'] ?? 0, 1) }}
                                </small>

                                <small class="text-muted">
                                    {{ Str::substr($movie['release_date'] ?? $movie['first_air_date'] ?? 'N/A', 0, 4) }}
                                </small>
                            </div>

                        </div>
                    </div>
                </a>
            </div>
        @endforeach

        </div>
    </section>

    {{-- popular --}}
    <section class="mt-5" wire:intersect:enter.once.margin.300px="loadPopularMovies">
         <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold text-white m-0">
                <i class="bi bi-film text-warning me-2"></i> Popular Today
            </h3>
            <a href="{{ route('explore') }}" wire:navigate class="text-warning text-decoration-none small fw-bold">
                View All <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="row row-cols-1 row-cols-md-3 row-cols-lg-6 g-4">
           
        @foreach($popularMovies as $movie)
            <div class="col">
                <a href="{{ route('movie.show', $movie['id']) }}"
                wire:navigate
                class="text-decoration-none">

                    <div class="card bg-dark text-white border-secondary h-100 shadow-sm rounded-3 overflow-hidden hover-card">

                        @if(!empty($movie['poster_path']))
                            <img
                                src="https://image.tmdb.org/t/p/w500{{ $movie['poster_path'] }}"
                                class="card-img-top"
                                alt="{{ $movie['title'] ?? $movie['name'] }}"
                                style="height: 280px; object-fit: cover;"
                            >
                        @else
                            <div class="bg-secondary text-center d-flex align-items-center justify-content-center"
                                style="height: 280px;">
                                No Poster
                            </div>
                        @endif

                        <div class="card-body p-3 d-flex flex-column justify-content-between">

                            <h6 class="card-title text-white text-truncate fw-bold mb-1">
                                {{ $movie['title'] ?? $movie['name'] }}
                            </h6>

                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <small class="text-warning">
                                    <i class="bi bi-star-fill"></i>
                                    {{ number_format($movie['vote_average'] ?? 0, 1) }}
                                </small>

                                <small class="text-muted">
                                    {{ Str::substr($movie['release_date'] ?? $movie['first_air_date'] ?? 'N/A', 0, 4) }}
                                </small>
                            </div>

                        </div>
                    </div>
                </a>
            </div>
        @endforeach

        </div>
    </section>

    {{-- top rated --}}
      <section class="mt-5" wire:intersect:enter.once.margin.300px="loadTopRatedMovies">
         <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold text-white m-0">
                <i class="bi bi-film text-warning me-2"></i> Top Rated Movies
            </h3>
            <a href="{{ route('explore') }}" wire:navigate class="text-warning text-decoration-none small fw-bold">
                View All <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="row row-cols-1 row-cols-md-3 row-cols-lg-6 g-4">
           
        @foreach($topRatedMovies as $movie)
            <div class="col">
                <a href="{{ route('movie.show', $movie['id']) }}"
                wire:navigate
                class="text-decoration-none">

                    <div class="card bg-dark text-white border-secondary h-100 shadow-sm rounded-3 overflow-hidden hover-card">

                        @if(!empty($movie['poster_path']))
                            <img
                                src="https://image.tmdb.org/t/p/w500{{ $movie['poster_path'] }}"
                                class="card-img-top"
                                alt="{{ $movie['title'] ?? $movie['name'] }}"
                                style="height: 280px; object-fit: cover;"
                            >
                        @else
                            <div class="bg-secondary text-center d-flex align-items-center justify-content-center"
                                style="height: 280px;">
                                No Poster
                            </div>
                        @endif

                        <div class="card-body p-3 d-flex flex-column justify-content-between">

                            <h6 class="card-title text-white text-truncate fw-bold mb-1">
                                {{ $movie['title'] ?? $movie['name'] }}
                            </h6>

                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <small class="text-warning">
                                    <i class="bi bi-star-fill"></i>
                                    {{ number_format($movie['vote_average'] ?? 0, 1) }}
                                </small>

                                <small class="text-muted">
                                    {{ Str::substr($movie['release_date'] ?? $movie['first_air_date'] ?? 'N/A', 0, 4) }}
                                </small>
                            </div>

                        </div>
                    </div>
                </a>
            </div>
        @endforeach

        </div>
    </section>

    {{-- popular Tv Shows --}}
    <section class="mt-5" wire:intersect:enter.once.margin.300px="loadedPopularTv">
         <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold text-white m-0">
                <i class="bi bi-film text-warning me-2"></i> Popular TV Shows
            </h3>
            <a href="{{ route('explore') }}" wire:navigate class="text-warning text-decoration-none small fw-bold">
                View All <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="row row-cols-1 row-cols-md-3 row-cols-lg-6 g-4">
           
        @foreach($popularTvShows as $movie)
            <div class="col">
                <a href="{{ route('series.show', $movie['id']) }}"
                wire:navigate
                class="text-decoration-none">

                    <div class="card bg-dark text-white border-secondary h-100 shadow-sm rounded-3 overflow-hidden hover-card">

                        @if(!empty($movie['poster_path']))
                            <img
                                src="https://image.tmdb.org/t/p/w500{{ $movie['poster_path'] }}"
                                class="card-img-top"
                                alt="{{ $movie['title'] ?? $movie['name'] }}"
                                style="height: 280px; object-fit: cover;"
                            >
                        @else
                            <div class="bg-secondary text-center d-flex align-items-center justify-content-center"
                                style="height: 280px;">
                                No Poster
                            </div>
                        @endif

                        <div class="card-body p-3 d-flex flex-column justify-content-between">

                            <h6 class="card-title text-white text-truncate fw-bold mb-1">
                                {{ $movie['title'] ?? $movie['name'] }}
                            </h6>

                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <small class="text-warning">
                                    <i class="bi bi-star-fill"></i>
                                    {{ number_format($movie['vote_average'] ?? 0, 1) }}
                                </small>

                                <small class="text-muted">
                                    {{ Str::substr($movie['release_date'] ?? $movie['first_air_date'] ?? 'N/A', 0, 4) }}
                                </small>
                            </div>

                        </div>
                    </div>
                </a>
            </div>
        @endforeach

        </div>
    </section>
    




</div>