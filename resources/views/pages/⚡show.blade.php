<?php

use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::app')]
class extends Component
{

    public $movie = [];
    public $trailerKey = null;
    public $cast = [];
    public $similarMovies = [];
    
    public $servers = [];
    public $selectedServerId = 'vidlink';

    public function mount($id)
    {
        $this->servers = [
            [
                "id" => "vidlink",
                "name" => "VidLink",
                "url" => "https://vidlink.pro",
                "movie_url_pattern" => "{url}/movie/{tmdbId}?autoplay=true",
            ],
            [
                "id" => "vidsrc",
                "name" => "VidSrc",
                "url" => "https://vidsrc.sbs",
                "movie_url_pattern" => "{url}/embed/movie/{tmdbId}?autoplay=true",
            ],
            [
                "id" => "screenscape",
                "name" => "ScreenScape",
                "url" => "https://screenscape.me",
                "movie_url_pattern" => "{url}/embed?tmdb={tmdbId}&type=movie&autoplay=true",
            ],
             [
                "id" => "cineplay",
                "name" => "CinePlay",
                "url" => "https://www.cineplay.to",
                "movie_url_pattern" => "{url}/{type}/{tmdbId}?play=true",
            ],
            [
                "id" => "videasy",
                "name" => "Videasy",
                "url" => "https://player.videasy.to",
                "movie_url_pattern" => "{url}/{type}/{tmdbId}"
             ],
             [
                "id" => "rive",
                "name" => "Rive",
                "url" => "https://www.rivestream.app",
                "movie_url_pattern" => "{url}/watch?type=movie&id={tmdbId}"
             ],

        ];

        $response = Http::withToken(config('services.tmdb.token'))
            ->get("https://api.themoviedb.org/3/movie/{$id}", [
                'append_to_response' => 'videos,credits,similar'
            ]);

        if ($response->failed()) {
            abort(404, 'Movie not found');
        }

        $this->movie = $response->json();
        
        $videos = $this->movie['videos']['results'] ?? [];
        foreach ($videos as $video) {
            if ($video['site'] === 'YouTube' && $video['type'] === 'Trailer') {
                $this->trailerKey = $video['key'];
                break;
            }
        }
        $this->cast = array_slice($this->movie['credits']['cast'] ?? [], 0, 6);
        $this->similarMovies = array_slice($this->movie['similar']['results'] ?? [], 0, 6);

        $this->updateEmbedUrl();
    }



    private function updateEmbedUrl()
    {
        $tmdbId = $this->movie['id'] ?? null;
        if (!$tmdbId) return;

        $server = collect($this->servers)->firstWhere('id', $this->selectedServerId);

        if ($server && !empty($server['movie_url_pattern'])) {
            $url = str_replace('{url}', $server['url'], $server['movie_url_pattern']);
            $this->currentEmbedUrl = str_replace('{tmdbId}', $tmdbId, $url);
        }
    }   


};
    
    
?>



<div>
   <div>
    <!-- BACK BUTTON -->
    <div class="mb-4">
        <a href="{{ url()->previous() }}" wire:navigate class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </div>

    <!-- CINEMATIC HERO BANNER -->
    <div class="position-relative rounded-4 overflow-hidden border border-secondary shadow-lg mb-5 bg-dark"
         style="background: linear-gradient(to right, rgba(15,15,15,0.95) 35%, rgba(15,15,15,0.6)), 
                url('https://image.tmdb.org/t/p/original{{ $movie['backdrop_path'] ?? '' }}') center/cover no-repeat;">
        
        <div class="row g-4 p-4 p-lg-5 align-items-center">
            <div class="col-md-4 col-lg-3 text-center">
                @if(!empty($movie['poster_path']))
                    <img src="https://image.tmdb.org/t/p/w500{{ $movie['poster_path'] }}" 
                         class="img-fluid rounded-3 shadow border border-secondary" alt="{{ $movie['title'] ?? '' }}">
                @else
                    <div class="bg-secondary text-white rounded-3 d-flex align-items-center justify-content-center" style="height: 380px;">No Poster</div>
                @endif
            </div>

            <div class="col-md-8 col-lg-9 text-white">
                <h1 class="display-5 fw-bold mb-1">
                    {{ $movie['title'] ?? '' }}
                    @if(!empty($movie['release_date']))
                        <span class="text-secondary fw-normal fs-3">({{ Str::substr($movie['release_date'], 0, 4) }})</span>
                    @endif
                </h1>

                @if(!empty($movie['tagline']))
                    <p class="fst-italic text-warning mb-3">"{{ $movie['tagline'] }}"</p>
                @endif

                <div class="d-flex flex-wrap align-items-center gap-3 mb-4 text-secondary small fw-semibold">
                    <span class="badge bg-warning text-dark fs-6">
                        <i class="bi bi-star-fill me-1"></i> {{ number_format($movie['vote_average'] ?? 0, 1) }}
                    </span>
                    @if(!empty($movie['runtime']))
                        <span><i class="bi bi-clock me-1 text-warning"></i> {{ floor($movie['runtime'] / 60) }}h {{ $movie['runtime'] % 60 }}m</span>
                    @endif
                </div>

                <p class="text-light opacity-75 col-lg-10 mb-4" style="line-height: 1.7;">
                    {{ $movie['overview'] ?? 'No overview available.' }}
                </p>

                <!-- PLAY BUTTON TRIGGERS THE MODAL -->
                <button type="button" class="btn btn-warning fw-bold px-4 py-2 shadow" data-bs-toggle="modal" data-bs-target="#moviePlayerModal">
                    <i class="bi bi-play-fill fs-5 me-1"></i> Play Movie
                </button>
            </div>
        </div>
    </div>

    <!-- MOVIE PLAYER MODAL -->
    <div class="modal fade" id="moviePlayerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content bg-dark border-secondary shadow-lg">
            
            <div class="modal-header border-secondary align-items-center">
                <h5 class="modal-title text-white m-0">
                    <i class="bi bi-play-circle-fill text-warning me-2"></i> 
                    {{ $movie['title'] ?? '' }}
                </h5>

                <!-- Server Selector Dropdown (Handled via JS so modal stays open) -->
                <div class="d-flex align-items-center gap-2 ms-auto me-3">
                    <span class="text-secondary small fw-semibold">Server:</span>
                    <select id="serverSelector" class="form-select form-select-sm bg-black text-white border-secondary">
                        @foreach($servers as $server)
                            @if(!empty($server['movie_url_pattern']))
                                <option value="{{ $server['id'] }}">{{ $server['name'] }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-0">
                <div class="ratio ratio-16x9 bg-black">
                    <iframe id="movieIframe" 
                            class="w-100 h-100 border-0" 
                            allowfullscreen>
                    </iframe>
                </div>
            </div>

            <div class="modal-footer border-secondary justify-content-between py-2">
                <small class="text-secondary">
                    <i class="bi bi-info-circle me-1"></i> If playback fails, switch servers from the dropdown above.
                </small>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close Player</button>
            </div>

        </div>
    </div>
</div>

       <!-- TOP CAST SECTION -->
    @if(count($cast) > 0)
        <section class="mb-5">
            <h4 class="fw-bold text-white mb-3"><i class="bi bi-people-fill text-warning me-2"></i>Top Cast</h4>
            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3">
                @foreach($cast as $person)
                    <div class="col">
                        <div class="card bg-dark text-white border-secondary h-100 rounded-3 overflow-hidden">
                            @if(!empty($person['profile_path']))
                                <img src="https://image.tmdb.org/t/p/w300{{ $person['profile_path'] }}" 
                                     class="card-img-top object-fit-cover" style="height: 200px;" alt="{{ $person['name'] }}">
                            @else
                                <div class="bg-secondary d-flex align-items-center justify-content-center text-white" style="height: 200px;">
                                    <i class="bi bi-person fs-1"></i>
                                </div>
                            @endif
                            <div class="card-body p-2">
                                <h6 class="card-title fw-bold mb-0 small text-truncate">{{ $person['name'] }}</h6>
                                <small class="text-secondary text-truncate d-block">{{ $person['character'] }}</small>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- SIMILAR MOVIES SECTION -->
    @if(count($similarMovies) > 0)
        <section class="mb-5">
            <h4 class="fw-bold text-white mb-3"><i class="bi bi-collection-play text-warning me-2"></i>Similar Movies</h4>
            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3">
                @foreach($similarMovies as $sim)
                    <div class="col">
                        <a href="{{ route('movie.show', $sim['id']) }}" wire:navigate class="text-decoration-none">
                            <div class="card bg-dark text-white border-secondary h-100 rounded-3 overflow-hidden hover-card">
                                @if(!empty($sim['poster_path']))
                                    <img src="https://image.tmdb.org/t/p/w500{{ $sim['poster_path'] }}" 
                                         class="card-img-top object-fit-cover" style="height: 240px;" alt="{{ $sim['title'] }}">
                                @else
                                    <div class="bg-secondary d-flex align-items-center justify-content-center" style="height: 240px;">No Poster</div>
                                @endif
                                <div class="card-body p-2">
                                    <h6 class="card-title fw-bold mb-1 small text-truncate text-white">{{ $sim['title'] }}</h6>
                                    <small class="text-warning"><i class="bi bi-star-fill"></i> {{ number_format($sim['vote_average'] ?? 0, 1) }}</small>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif




    {{-- modal ng trailer --}}
    @if($trailerKey)
        <div class="modal fade" id="trailerModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content bg-dark border-secondary">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-white">{{ $movie['title'] ?? '' }} - Official Trailer</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-0">
                        <div class="ratio ratio-16x9">
                            <iframe id="trailerIframe" 
                                    src="https://www.youtube.com/embed/{{ $trailerKey }}" 
                                    title="YouTube video player" 
                                    allowfullscreen></iframe>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <script>
        document.getElementById('trailerModal')?.addEventListener('hidden.bs.modal', function () {
        const iframe = document.getElementById('trailerIframe');
        if (iframe) iframe.src = iframe.src;
        });
    </script>

     <script>
    document.addEventListener('livewire:navigated', function () {
        const playerModal = document.getElementById('moviePlayerModal');
        const iframe = document.getElementById('movieIframe');
        const serverSelector = document.getElementById('serverSelector');
        
      
        const tmdbId = "{{ $movie['id'] ?? '' }}";
        const servers = @json($servers);

        function getActiveServerUrl(serverId) {
            const server = servers.find(s => s.id === serverId);
            if (!server || !server.movie_url_pattern) return '';

            return server.movie_url_pattern
                .replace('{url}', server.url)
                .replace('{tmdbId}', tmdbId);
        }

        if (playerModal && iframe && serverSelector) {
           
            const newModal = playerModal.cloneNode(true);
            playerModal.parentNode.replaceChild(newModal, playerModal);
            
            const freshModal = document.getElementById('moviePlayerModal');
            const freshIframe = document.getElementById('movieIframe');
            const freshSelector = document.getElementById('serverSelector');

            freshModal.addEventListener('show.bs.modal', function () {
                const activeServerId = freshSelector.value;
                freshIframe.src = getActiveServerUrl(activeServerId);
            });

            freshSelector.addEventListener('change', function () {
                const newServerId = this.value;
                freshIframe.src = getActiveServerUrl(newServerId);
            });

            freshModal.addEventListener('hidden.bs.modal', function () {
                freshIframe.src = '';
            });
        }
    });
</script>

        
    @endif
</div>