<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::app')]
class extends Component
{
    public array $tv = [];
    public ?string $trailerKey = null;
    public array $cast = [];
    public array $similarShows = [];
    public array $seasons = [];
    public array $episodes = [];
    public ?int $selectedSeasonNumber = null;
    public ?int $selectedEpisodeNumber = null;
    public array $servers = [];
    public ?string $selectedServerId = 'vidlink';
    public string $currentEmbedUrl = '';

    

    public function mount(int|string $id): void
    {
        $this->servers = config('services.servers') ?? [];

        $defaultServer = collect($this->servers)->first(
            fn ($server) => ($server['id'] ?? null) === $this->selectedServerId
                && ! empty($server['tv_url_pattern'])
        );

        if (! $defaultServer) {
            $firstTvServer = collect($this->servers)->first(
                fn ($server) => ! empty($server['tv_url_pattern'])
            );

            $this->selectedServerId = $firstTvServer['id'] ?? null;
        }

        $data = Cache::remember("tmdb_tv_{$id}", 1800, function () use ($id) {
            $response = Http::withToken(config('services.tmdb.token'))
                ->get("https://api.themoviedb.org/3/tv/{$id}", [
                    'append_to_response' => 'videos,credits,similar',
                ]);

            return $response->successful() ? $response->json() : null;
        });

        if (! $data) {
            abort(404, 'TV show not found');
        }

        $this->tv = [
            'id' => $data['id'],
            'name' => $data['name'] ?? '',
            'overview' => $data['overview'] ?? '',
            'poster_path' => $data['poster_path'] ?? null,
            'backdrop_path' => $data['backdrop_path'] ?? null,
            'first_air_date' => $data['first_air_date'] ?? null,
            'vote_average' => $data['vote_average'] ?? null,
        ];

        $trailers = collect($data['videos']['results'] ?? [])
            ->filter(fn ($video) => ($video['site'] ?? null) === 'YouTube'
                && ($video['type'] ?? null) === 'Trailer'
                && ! empty($video['key']));

        $trailer = $trailers->first(fn ($video) => ($video['official'] ?? false) === true)
            ?? $trailers->first();

        $this->trailerKey = $trailer['key'] ?? null;

        $this->cast = collect($data['credits']['cast'] ?? [])
            ->take(6)
            ->map(fn ($person) => [
                'id' => $person['id'],
                'name' => $person['name'] ?? '',
                'character' => $person['character'] ?? '',
                'profile_path' => $person['profile_path'] ?? null,
            ])
            ->all();

        $this->similarShows = collect($data['similar']['results'] ?? [])
            ->take(6)
            ->map(fn ($show) => [
                'id' => $show['id'],
                'name' => $show['name'] ?? '',
                'poster_path' => $show['poster_path'] ?? null,
                'first_air_date' => $show['first_air_date'] ?? null,
            ])
            ->all();

        $this->seasons = collect($data['seasons'] ?? [])
            ->map(fn ($season) => [
                'season_number' => (int) ($season['season_number'] ?? 0),
                'name' => $season['name'] ?? '',
                'episode_count' => (int) ($season['episode_count'] ?? 0),
            ])
            ->all();

        $firstSeason = collect($this->seasons)->first(
            fn ($season) => $season['season_number'] > 0 && $season['episode_count'] > 0
        ) ?? collect($this->seasons)->first(
            fn ($season) => $season['episode_count'] > 0
        );

        if ($firstSeason) {
            $this->loadSeason($firstSeason['season_number']);
        }
    }

    public function loadSeason(int|string $seasonNumber): void
    {
        $seasonNumber = (int) $seasonNumber;

        $seasonExists = collect($this->seasons)->contains(
            fn ($season) => $season['season_number'] === $seasonNumber
                && $season['episode_count'] > 0
        );

        if (! $seasonExists) {
            $this->resetSeasonSelection();
            return;
        }

        $this->selectedSeasonNumber = $seasonNumber;

        $seasonData = Cache::remember(
            "tmdb_tv_{$this->tv['id']}_season_{$seasonNumber}",
            1800,
            function () use ($seasonNumber) {
                $response = Http::withToken(config('services.tmdb.token'))
                    ->get("https://api.themoviedb.org/3/tv/{$this->tv['id']}/season/{$seasonNumber}");

                return $response->successful() ? $response->json() : null;
            }
        );

        if (! $seasonData) {
            $this->resetSeasonSelection();
            return;
        }

        $this->episodes = collect($seasonData['episodes'] ?? [])
            ->map(fn ($ep) => [
                'episode_number' => (int) ($ep['episode_number'] ?? 0),
                'name' => $ep['name'] ?? '',
                'overview' => $ep['overview'] ?? '',
                'still_path' => $ep['still_path'] ?? null,
            ])
            ->all();

        $this->selectedEpisodeNumber = $this->episodes[0]['episode_number'] ?? null;

        $this->updateEmbedUrl();
    }

    public function selectEpisode(int|string $episodeNumber): void
    {
        $episodeNumber = (int) $episodeNumber;

        $episodeExists = collect($this->episodes)->contains(
            fn ($episode) => $episode['episode_number'] === $episodeNumber
        );

        if (! $episodeExists) {
            return;
        }

        $this->selectedEpisodeNumber = $episodeNumber;
        $this->updateEmbedUrl();

        $this->dispatch('open-tv-player');
    }

    public function updatedSelectedServerId(): void
    {
        $this->updateEmbedUrl();
        $this->dispatch('tv-player-url-updated');
    }

    #[Computed]
    public function availableTvServers()
    {
        return collect($this->servers)
            ->filter(fn ($server) => ! empty($server['tv_url_pattern']))
            ->values();
    }

    private function resetSeasonSelection(): void
    {
        $this->episodes = [];
        $this->selectedSeasonNumber = null;
        $this->selectedEpisodeNumber = null;
        $this->currentEmbedUrl = '';
    }

    private function updateEmbedUrl(): void
    {
        if (
            empty($this->tv['id'])
            || $this->selectedSeasonNumber === null
            || $this->selectedEpisodeNumber === null
            || empty($this->selectedServerId)
        ) {
            $this->currentEmbedUrl = '';
            return;
        }

        $server = collect($this->servers)->firstWhere('id', $this->selectedServerId);

        if (
            ! $server
            || empty($server['url'])
            || empty($server['tv_url_pattern'])
        ) {
            $this->currentEmbedUrl = '';
            return;
        }

        $type = $server['tv_alias'] ?? 'tv';

        $this->currentEmbedUrl = strtr(
            $server['tv_url_pattern'],
            [
                '{url}' => rtrim($server['url'], '/'),
                '{tmdbId}' => (string) $this->tv['id'],
                '{type}' => $type,
                '{season}' => (string) $this->selectedSeasonNumber,
                '{episode}' => (string) $this->selectedEpisodeNumber,
            ]
        );
    }
};

?>

<div>
    
    <div class="mb-4">
        <a href="{{ url()->previous() }}" wire:navigate class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </div>

   
    {{-- backgroound poster at some info --}}
    <div class="position-relative rounded-4 overflow-hidden border border-secondary shadow-lg mb-5 bg-dark"
         style="background: linear-gradient(to right, rgba(15,15,15,0.95) 35%, rgba(15,15,15,0.6)), url('https://image.tmdb.org/t/p/original{{ $tv['backdrop_path'] ?? '' }}') center/cover no-repeat;">

        <div class="row g-4 p-4 p-lg-5 align-items-center">
            <div class="col-md-4 col-lg-3 text-center">
                @if(!empty($tv['poster_path']))
                    <img src="https://image.tmdb.org/t/p/w500{{ $tv['poster_path'] }}"
                         class="img-fluid rounded-3 shadow border border-secondary"
                         alt="{{ $tv['name'] ?? 'TV show' }}">
                @else
                    <div class="bg-secondary text-white rounded-3 d-flex align-items-center justify-content-center"
                         style="height: 380px;">
                        No Poster
                    </div>
                @endif
            </div>

            <div class="col-md-8 col-lg-9 text-white">
                <h1 class="display-5 fw-bold mb-1">
                    {{ $tv['name'] ?? '' }}
                    @if(!empty($tv['first_air_date']))
                        <span class="text-secondary fw-normal fs-3">
                            ({{ substr($tv['first_air_date'], 0, 4) }})
                        </span>
                    @endif
                </h1>

                @if(!empty($tv['tagline']))
                    <p class="fst-italic text-warning mb-3">"{{ $tv['tagline'] }}"</p>
                @endif

                <div class="d-flex flex-wrap align-items-center gap-3 mb-4 text-secondary small fw-semibold">
                    <span class="badge bg-warning text-dark fs-6">
                        <i class="bi bi-star-fill me-1"></i>
                        {{ number_format($tv['vote_average'] ?? 0, 1) }}
                    </span>

                    <span>
                        <i class="bi bi-collection me-1 text-warning"></i>
                        {{ $tv['number_of_seasons'] ?? 0 }} Seasons
                    </span>

                    <span>
                        <i class="bi bi-film me-1 text-warning"></i>
                        {{ $tv['number_of_episodes'] ?? 0 }} Episodes
                    </span>

                    <span>
                        <i class="bi bi-info-circle me-1 text-warning"></i>
                        {{ $tv['status'] ?? 'Unknown' }}
                    </span>
                </div>

                @if(!empty($tv['genres']))
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        @foreach($tv['genres'] as $genre)
                            <span class="badge bg-secondary bg-opacity-50 border border-secondary">
                                {{ $genre['name'] }}
                            </span>
                        @endforeach
                    </div>
                @endif

                <p class="text-light opacity-75 col-lg-10 mb-4" style="line-height: 1.7;">
                    {{ $tv['overview'] ?? 'No overview available.' }}
                </p>

                @if($trailerKey)
                    <button type="button"
                            class="btn btn-warning fw-bold px-4 py-2 shadow"
                            data-bs-toggle="modal"
                            data-bs-target="#tvTrailerModal">
                        <i class="bi bi-play-fill me-1"></i> Watch Trailer
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- episodes  --}}
    <section class="mb-5">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="fw-bold text-white mb-1">
                    <i class="bi bi-collection-play text-warning me-2"></i> Episodes
                </h4>
                <p class="text-secondary small mb-0">Choose an episode to open the player.</p>
            </div>

            <div style="min-width: 190px;">
                <select class="form-select bg-dark text-white border-secondary rounded-3"
                        wire:change="loadSeason($event.target.value)"
                        wire:loading.attr="disabled"
                        wire:target="loadSeason">
                    @foreach($seasons as $season)
                        @if(($season['episode_count'] ?? 0) > 0)
                            <option value="{{ $season['season_number'] }}"
                                    @selected($selectedSeasonNumber !== null && (int) $selectedSeasonNumber === (int) $season['season_number'])>
                                {{ $season['name'] }}
                            </option>
                        @endif
                    @endforeach
                </select>
            </div>
        </div>

        @php
            $activeSeason = collect($seasons)->first(
                fn ($season) => $selectedSeasonNumber !== null &&
                    (int) $season['season_number'] === (int) $selectedSeasonNumber
            );
        @endphp

        @if($activeSeason)
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <div>
                    <h6 class="text-white fw-bold mb-1">{{ $activeSeason['name'] }}</h6>
                    <small class="text-secondary">
                        {{ count($episodes) }} Episodes
                        @if(!empty($activeSeason['air_date']))
                            <span class="mx-1">•</span>
                            {{ substr($activeSeason['air_date'], 0, 4) }}
                        @endif
                    </small>
                </div>

                <span class="badge rounded-pill bg-secondary bg-opacity-25 text-light border border-secondary px-3 py-2">
                    Season {{ $selectedSeasonNumber }}
                </span>
            </div>
        @endif

        <div wire:loading wire:target="loadSeason" class="text-center text-warning py-4">
            <div class="spinner-border spinner-border-sm me-2" role="status"></div>
            Loading episodes...
        </div>

        <div wire:loading.remove wire:target="loadSeason">
            @if(count($episodes) > 0)
                <div class="d-flex flex-column gap-3">
                    @foreach($episodes as $episode)
                        @php
                            $isSelected = $selectedEpisodeNumber !== null &&
                                (int) $selectedEpisodeNumber === (int) $episode['episode_number'];
                        @endphp

                        <button type="button"
                                wire:click="selectEpisode({{ $episode['episode_number'] }})"
                                wire:key="episode-{{ $selectedSeasonNumber }}-{{ $episode['episode_number'] }}"
                                wire:loading.attr="disabled"
                                wire:target="selectEpisode"
                                class="card bg-dark text-start text-white border rounded-3 overflow-hidden w-100 {{ $isSelected ? 'border-warning shadow' : 'border-secondary' }}">

                            <div class="row g-0 align-items-center">
                                <div class="col-12 col-sm-4 col-lg-3">
                                    <div class="position-relative overflow-hidden bg-black" style="height: 170px;">
                                        @if(!empty($episode['still_path']))
                                            <img src="https://image.tmdb.org/t/p/w500{{ $episode['still_path'] }}"
                                                 alt="{{ $episode['name'] ?? 'Episode' }}"
                                                 class="w-100 h-100"
                                                 style="object-fit: cover;">
                                        @else
                                            <div class="d-flex align-items-center justify-content-center h-100 text-secondary">
                                                <i class="bi bi-image fs-1"></i>
                                            </div>
                                        @endif

                                        <div class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center"
                                             style="background: rgba(0,0,0,.25);">
                                            <span class="rounded-circle d-flex align-items-center justify-content-center {{ $isSelected ? 'bg-warning text-dark' : 'bg-dark bg-opacity-75 text-white' }}"
                                                  style="width: 48px; height: 48px;">
                                                <i class="bi bi-play-fill fs-3"></i>
                                            </span>
                                        </div>

                                        <span class="position-absolute bottom-0 start-0 m-2 badge bg-dark bg-opacity-75">
                                            EP {{ str_pad($episode['episode_number'], 2, '0', STR_PAD_LEFT) }}
                                        </span>
                                    </div>
                                </div>

                                <div class="col-12 col-sm-8 col-lg-9">
                                    <div class="card-body p-3 p-lg-4">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <div>
                                                <small class="text-warning fw-semibold">
                                                    Season {{ $selectedSeasonNumber }}
                                                    • Episode {{ $episode['episode_number'] }}
                                                </small>
                                                <h6 class="fw-bold text-white mt-1 mb-0">
                                                    {{ $episode['name'] ?? 'Untitled Episode' }}
                                                </h6>
                                            </div>

                                            @if($isSelected)
                                                <span class="badge bg-warning text-dark flex-shrink-0">
                                                    <i class="bi bi-check-circle-fill me-1"></i> Selected
                                                </span>
                                            @endif
                                        </div>

                                        <p class="text-secondary small mb-3" style="line-height: 1.6;">
                                            {{ $episode['overview'] ?: 'No description available for this episode.' }}
                                        </p>

                                        <div class="d-flex flex-wrap align-items-center gap-3">
                                            @if(!empty($episode['air_date']))
                                                <small class="text-secondary">
                                                    <i class="bi bi-calendar3 me-1"></i>
                                                    {{ $episode['air_date'] }}
                                                </small>
                                            @endif

                                            @if(!empty($episode['runtime']))
                                                <small class="text-secondary">
                                                    <i class="bi bi-clock me-1"></i>
                                                    {{ $episode['runtime'] }} min
                                                </small>
                                            @endif

                                            @if(isset($episode['vote_average']))
                                                <small class="text-warning">
                                                    <i class="bi bi-star-fill me-1"></i>
                                                    {{ number_format($episode['vote_average'], 1) }}
                                                </small>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </button>
                    @endforeach
                </div>
            @else
                <div class="text-center bg-dark border border-secondary rounded-4 p-5">
                    <i class="bi bi-collection-play fs-1 text-secondary"></i>
                    <h6 class="text-white fw-bold mt-3">No Episodes Available</h6>
                    <p class="text-secondary small mb-0">
                        There are currently no episodes listed for this season.
                    </p>
                </div>
            @endif
        </div>
    </section>

    {{-- casts --}}
    @if(count($cast) > 0)
        <section class="mb-5">
            <h4 class="fw-bold text-white mb-3">
                <i class="bi bi-people-fill text-warning me-2"></i> Top Cast
            </h4>

            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3">
                @foreach($cast as $person)
                    <div class="col">
                        <div class="card bg-dark text-white border-secondary h-100 rounded-3 overflow-hidden">
                            @if(!empty($person['profile_path']))
                                <img src="https://image.tmdb.org/t/p/w300{{ $person['profile_path'] }}"
                                     class="card-img-top object-fit-cover"
                                     style="height: 200px;"
                                     alt="{{ $person['name'] }}">
                            @else
                                <div class="bg-secondary d-flex align-items-center justify-content-center text-white"
                                     style="height: 200px;">
                                    <i class="bi bi-person fs-1"></i>
                                </div>
                            @endif

                            <div class="card-body p-2">
                                <h6 class="fw-bold mb-0 small text-truncate">{{ $person['name'] }}</h6>
                                <small class="text-secondary text-truncate d-block">
                                    {{ $person['character'] ?? '' }}
                                </small>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- similar shows --}}
    @if(count($similarShows) > 0)
        <section class="mb-5">
            <h4 class="fw-bold text-white mb-3">
                <i class="bi bi-collection-play text-warning me-2"></i> Similar TV Shows
            </h4>

            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3">
                @foreach($similarShows as $similar)
                    <div class="col">
                        <a href="{{ route('series.show', $similar['id']) }}"
                           wire:navigate
                           class="text-decoration-none">

                            <div class="card bg-dark text-white border-secondary h-100 rounded-3 overflow-hidden">
                                @if(!empty($similar['poster_path']))
                                    <img src="https://image.tmdb.org/t/p/w500{{ $similar['poster_path'] }}"
                                         class="card-img-top object-fit-cover"
                                         style="height: 240px;"
                                         alt="{{ $similar['name'] }}">
                                @else
                                    <div class="bg-secondary d-flex align-items-center justify-content-center"
                                         style="height: 240px;">
                                        No Poster
                                    </div>
                                @endif

                                <div class="card-body p-2">
                                    <h6 class="fw-bold mb-1 small text-truncate text-white">
                                        {{ $similar['name'] }}
                                    </h6>
                                    <small class="text-warning">
                                        <i class="bi bi-star-fill"></i>
                                        {{ number_format($similar['vote_average'] ?? 0, 1) }}
                                    </small>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- player modals  --}}
    <div class="modal fade" id="tvPlayerModal" tabindex="-1" aria-hidden="true"  wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content bg-dark border-secondary shadow-lg">

                <div class="modal-header border-secondary align-items-center">
                    <div>
                        <h5 class="modal-title text-white m-0">
                            <i class="bi bi-play-circle-fill text-warning me-2"></i>
                            {{ $tv['name'] ?? '' }}
                        </h5>
                        <small class="text-secondary">
                            Season {{ $selectedSeasonNumber }}
                            • Episode {{ $selectedEpisodeNumber }}
                        </small>
                    </div>

                    <div class="d-flex align-items-center gap-2 ms-auto me-3">
                        <span class="text-secondary small fw-semibold">Server:</span>

                        <select id="tvServerSelector"
                                class="form-select form-select-sm bg-black text-white border-secondary"
                                wire:model.live="selectedServerId"
                                @disabled($this->availableTvServers->isEmpty())>
                            @forelse($this->availableTvServers as $server)
                                <option value="{{ $server['id'] }}">
                                    {{ $server['name'] }}
                                </option>
                            @empty
                                <option value="">No TV server configured</option>
                            @endforelse
                        </select>
                    </div>

                    <button type="button"
                            class="btn-close btn-close-white"
                            data-bs-dismiss="modal"
                            aria-label="Close"></button>
                </div>

                <div class="modal-body p-0">
                    <div class="ratio ratio-16x9 bg-black">
                        <iframe id="tvIframe"
                                src="about:blank"
                                data-player-url="{{ $currentEmbedUrl }}"
                                class="w-100 h-100 border-0"
                                title="TV episode player"
                                allowfullscreen
                                allow="autoplay; fullscreen; picture-in-picture"
                                referrerpolicy="strict-origin-when-cross-origin"></iframe>
                    </div>
                </div>

                <div class="modal-footer border-secondary justify-content-between py-2">
                    <small class="text-secondary">
                        <i class="bi bi-info-circle me-1"></i>
                        If playback fails, try another supported provider.
                    </small>

                    <button type="button"
                            class="btn btn-secondary btn-sm"
                            data-bs-dismiss="modal">
                        Close Player
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- modal trailers --}}
    @if($trailerKey)
        <div class="modal fade" id="tvTrailerModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content bg-dark border-secondary">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-white">
                            {{ $tv['name'] ?? '' }} - Official Trailer
                        </h5>
                        <button type="button"
                                class="btn-close btn-close-white"
                                data-bs-dismiss="modal"
                                aria-label="Close"></button>
                    </div>

                    <div class="modal-body p-0">
                        <div class="ratio ratio-16x9">
                            <iframe id="tvTrailerIframe"
                                    src="about:blank"
                                    data-trailer-url="https://www.youtube.com/embed/{{ $trailerKey }}?autoplay=1"
                                    title="YouTube trailer"
                                    allow="autoplay; encrypted-media; picture-in-picture"
                                    allowfullscreen></iframe>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

  
    @script
    <script>
        const tvPlayerModalElement = document.getElementById('tvPlayerModal');

        if (tvPlayerModalElement && !tvPlayerModalElement.dataset.eventsBound) {
            tvPlayerModalElement.dataset.eventsBound = 'true';

            tvPlayerModalElement.addEventListener('show.bs.modal', () => {
                const iframe = document.getElementById('tvIframe');
                if (iframe) {
                    iframe.src = iframe.dataset.playerUrl || 'about:blank';
                }
            });

            tvPlayerModalElement.addEventListener('hidden.bs.modal', () => {
                const iframe = document.getElementById('tvIframe');
                if (iframe) {
                    iframe.src = 'about:blank';
                }
            });
        }

        // dispatch the player
        $wire.on('open-tv-player', () => {
            const modalElement = document.getElementById('tvPlayerModal');
            if (!modalElement) return;

            bootstrap.Modal.getOrCreateInstance(modalElement).show();
        });

        // dispatch the 
        $wire.on('tv-player-url-updated', () => {
            const modalElement = document.getElementById('tvPlayerModal');
            const iframe = document.getElementById('tvIframe');

            if (!modalElement || !iframe) return;

            if (modalElement.classList.contains('show')) {
                iframe.src = iframe.dataset.playerUrl || 'about:blank';
            }
        });

        const tvTrailerModalElement = document.getElementById('tvTrailerModal');

        if (tvTrailerModalElement && !tvTrailerModalElement.dataset.eventsBound) {
            tvTrailerModalElement.dataset.eventsBound = 'true';

            tvTrailerModalElement.addEventListener('show.bs.modal', () => {
                const iframe = document.getElementById('tvTrailerIframe');
                if (iframe) {
                    iframe.src = iframe.dataset.trailerUrl || 'about:blank';
                }
            });

            tvTrailerModalElement.addEventListener('hidden.bs.modal', () => {
                const iframe = document.getElementById('tvTrailerIframe');
                if (iframe) {
                    iframe.src = 'about:blank';
                }
            });
        }
    </script>
    @endscript
</div>