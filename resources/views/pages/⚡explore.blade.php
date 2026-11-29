
<?php

use Illuminate\Support\Facades\Http;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::app')]
class extends Component
{
    public string $search = '';
    public string $mediaType = 'all';
    public string $genre = '';
    public string $year = '';
    public string $sortBy = 'popularity.desc';

    public array $results = [];
    public array $genres = [];

    public int $page = 1;
    public int $totalPages = 1;
    public bool $hasMorePages = false;

    public function mount(): void
    {
        $this->search = request()->query('search', '');

        $this->loadGenres();
        $this->loadResults();
    }

    private function tmdb()
    {
        return Http::withToken(config('services.tmdb.token'))
            ->acceptJson();
    }

    private function loadGenres(): void
    {
        $movieResponse = $this->tmdb()
            ->get('https://api.themoviedb.org/3/genre/movie/list');

        $tvResponse = $this->tmdb()
            ->get('https://api.themoviedb.org/3/genre/tv/list');

        $movieGenres = $movieResponse->successful()
            ? $movieResponse->json('genres', [])
            : [];

        $tvGenres = $tvResponse->successful()
            ? $tvResponse->json('genres', [])
            : [];

        $this->genres = collect(array_merge($movieGenres, $tvGenres))
            ->unique('id')
            ->sortBy('name')
            ->values()
            ->all();
    }

    public function updatedSearch(): void
    {
        $this->resetResults();
    }

    public function updatedMediaType(): void
    {
        $this->resetResults();
    }

    public function updatedGenre(): void
    {
        $this->resetResults();
    }

    public function updatedYear(): void
    {
        $this->resetResults();
    }

    public function updatedSortBy(): void
    {
        $this->resetResults();
    }

    public function setMediaType(string $type): void
    {
        if (!in_array($type, ['all', 'movie', 'tv'])) {
            return;
        }

        $this->mediaType = $type;
        $this->resetResults();
    }

    private function resetResults(): void
    {
        $this->page = 1;
        $this->results = [];

        $this->loadResults();
    }

    public function loadMore(): void
    {
        if (!$this->hasMorePages) {
            return;
        }

        $this->page++;

        $this->loadResults(true);
    }

    private function loadResults(bool $append = false): void
    {
        $query = trim($this->search);

        if ($query !== '') {
            $this->searchResults($query, $append);
            return;
        }

        $this->discoverResults($append);
    }

    private function searchResults(string $query, bool $append): void
    {
        $response = $this->tmdb()->get(
            'https://api.themoviedb.org/3/search/multi',
            [
                'query' => $query,
                'include_adult' => false,
                'language' => 'en-US',
                'page' => $this->page,
            ]
        );

        if ($response->failed()) {
            $this->hasMorePages = false;
            return;
        }

        $data = $response->json();

        $results = collect($data['results'] ?? [])
            ->filter(function ($item) {
                $type = $item['media_type'] ?? '';

                return in_array($type, ['movie', 'tv'])
                    && (
                        $this->mediaType === 'all'
                        || $this->mediaType === $type
                    );
            })
            ->values()
            ->all();

        $this->totalPages = min($data['total_pages'] ?? 1, 500);

        $this->hasMorePages = $this->page < $this->totalPages;

        $this->results = $append
            ? array_merge($this->results, $results)
            : $results;
    }

    private function discoverResults(bool $append): void
    {
        $types = $this->mediaType === 'all'
            ? ['movie', 'tv']
            : [$this->mediaType];

        $allResults = [];
        $availablePages = [];

        foreach ($types as $type) {
            $endpoint = "https://api.themoviedb.org/3/discover/{$type}";

            $sort = $this->sortBy;

            if ($type === 'tv') {
                $sort = match ($sort) {
                    'primary_release_date.desc' => 'first_air_date.desc',
                    'primary_release_date.asc' => 'first_air_date.asc',
                    default => $sort,
                };
            }

            $params = [
                'language' => 'en-US',
                'sort_by' => $sort,
                'page' => $this->page,
                'include_adult' => false,
            ];

            if ($this->genre !== '') {
                $params['with_genres'] = $this->genre;
            }

            if ($this->year !== '') {
                $params[$type === 'movie'
                    ? 'primary_release_year'
                    : 'first_air_date_year'
                ] = $this->year;
            }

            $response = $this->tmdb()->get($endpoint, $params);

            if ($response->failed()) {
                continue;
            }

            $data = $response->json();

            $availablePages[] = min($data['total_pages'] ?? 1, 500);

            foreach ($data['results'] ?? [] as $item) {
                $item['media_type'] = $type;
                $allResults[] = $item;
            }
        }

    
        // Each API response is already sorted by the selected sort option.
        $combined = collect($allResults);

        if ($this->mediaType === 'all') {
            $combined = match ($this->sortBy) {
                'vote_average.desc' => $combined->sortByDesc('vote_average'),
                'primary_release_date.desc' => $combined->sortByDesc(
                    fn ($item) => $item['release_date']
                        ?? $item['first_air_date']
                        ?? ''
                ),
                'primary_release_date.asc' => $combined->sortBy(
                    fn ($item) => $item['release_date']
                        ?? $item['first_air_date']
                        ?? ''
                ),
                default => $combined->sortByDesc('popularity'),
            };
        }

        $results = $combined->values()->all();

        $this->totalPages = $availablePages
            ? min($availablePages)
            : 1;

        $this->hasMorePages = $this->page < $this->totalPages;

        $this->results = $append
            ? array_merge($this->results, $results)
            : $results;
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

    {{-- header --}}
    <div class="mb-4">
        <h2 class="fw-bold text-warning">Explore</h2>

        <p class="text-secondary">
            Discover movies and TV shows worth watching.
        </p>
    </div>

    {{-- search --}}
    <div class="mb-4">
        <input
            type="search"
            wire:model.live.debounce.500ms="search"
            class="form-control form-control-lg bg-dark text-light border-secondary"
            placeholder="Search movies and TV shows..."
        >
    </div>

    {{-- MEDIA TYPE TABS --}}
    <div class="d-flex flex-wrap gap-2 mb-4">

        <button
            wire:click="setMediaType('all')"
            class="btn {{ $mediaType === 'all' ? 'btn-warning' : 'btn-outline-secondary' }}"
        >
            All
        </button>

        <button
            wire:click="setMediaType('movie')"
            class="btn {{ $mediaType === 'movie' ? 'btn-warning' : 'btn-outline-secondary' }}"
        >
            Movies
        </button>

        <button
            wire:click="setMediaType('tv')"
            class="btn {{ $mediaType === 'tv' ? 'btn-warning' : 'btn-outline-secondary' }}"
        >
            TV Shows
        </button>

    </div>

    {{-- FILTERS --}}
    <div class="row g-2 mb-4">

        <div class="col-6 col-md-3">
            <select
                wire:model.live="genre"
                class="form-select bg-dark text-light border-secondary"
            >
                <option value="">All Genres</option>

                @foreach($genres as $item)
                    <option value="{{ $item['id'] }}">
                        {{ $item['name'] }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-md-3">
            <select
                wire:model.live="year"
                class="form-select bg-dark text-light border-secondary"
            >
                <option value="">Any Year</option>

                @for($yearOption = (int) date('Y'); $yearOption >= 1950; $yearOption--)
                    <option value="{{ $yearOption }}">
                        {{ $yearOption }}
                    </option>
                @endfor
            </select>
        </div>

        <div class="col-12 col-md-3">
            <select
                wire:model.live="sortBy"
                class="form-select bg-dark text-light border-secondary"
            >
                <option value="popularity.desc">Most Popular</option>
                <option value="vote_average.desc">Highest Rated</option>
                <option value="primary_release_date.desc">Newest</option>
                <option value="primary_release_date.asc">Oldest</option>
            </select>
        </div>

        <div class="col-12 col-md-3">
            <button
                wire:click="$set('genre', '')"
                class="btn btn-outline-warning w-100"
            >
                Clear Genre Filter
            </button>
        </div>

    </div>

    {{-- loader --}}
    <div wire:loading.delay wire:target="search,mediaType,genre,year,sortBy"
         class="text-center py-4">

        <div class="spinner-border text-warning"></div>

        <p class="text-secondary mt-2 mb-0">
            Finding movies and TV shows...
        </p>

    </div>

    {{--results --}}
    <div wire:loading.remove wire:target="search,mediaType,genre,year,sortBy">

        <div class="d-flex justify-content-between align-items-center mb-3">

            <h5 class="fw-bold mb-0">
                @if(trim($search) !== '')
                    Search results for "{{ $search }}"
                @else
                    Discover {{ $mediaType === 'all'
                        ? 'Movies & TV Shows'
                        : ($mediaType === 'movie' ? 'Movies' : 'TV Shows') }}
                @endif
            </h5>

            <span class="text-secondary small">
                {{ count($results) }} results loaded
            </span>

        </div>

        @if(count($results) > 0)

            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 row-cols-xl-6 g-3">

                @foreach($results as $item)
                    @php
                        $isTv = ($item['media_type'] ?? '') === 'tv';

                        $title = $isTv
                            ? ($item['name'] ?? '')
                            : ($item['title'] ?? '');
;

                        $date = $isTv
                            ? ($item['first_air_date'] ?? '')
                            : ($item['release_date'] ?? '');

                        $detailsUrl = $isTv
                            ? route('series.show', $item['id'])
                            : route('movie.show', $item['id']);

                        $poster = !empty($item['poster_path'])
                            ? 'https://image.tmdb.org/t/p/w500' . $item['poster_path']
                            : null;
                    @endphp

                    <div class="col" wire:key="explore-{{ $item['media_type'] }}-{{ $item['id'] }}">

                        <a
                            href="{{ $detailsUrl }}"
                            wire:navigate
                            class="text-decoration-none text-light"
                        >

                            <div class="card bg-dark border-secondary h-100 overflow-hidden">

                                @if($poster)
                                    <img
                                        src="{{ $poster }}"
                                        class="card-img-top"
                                        alt="{{ $title }}"
                                        loading="lazy"
                                        style="aspect-ratio: 2 / 3; object-fit: cover;"
                                    >
                                @else
                                    <div
                                        class="d-flex align-items-center justify-content-center bg-secondary"
                                        style="aspect-ratio: 2 / 3;"
                                    >
                                        <i class="bi bi-image fs-1"></i>
                                    </div>
                                @endif

                                <div class="card-body p-2">

                                    <h6 class="card-title text-truncate mb-1 text-white">
                                        {{$title}}
                                    </h6>

                                    <div class="d-flex justify-content-between align-items-center">

                                        <small class="text-secondary">
                                            {{ $date ? substr($date, 0, 4) : 'N/A' }}
                                        </small>

                                        <small class="text-warning">
                                            <i class="bi bi-star-fill"></i>
                                            {{ number_format($item['vote_average'] ?? 0, 1) }}
                                        </small>

                                    </div>

                                    <span class="badge mt-2 {{ $isTv ? 'bg-info text-dark' : 'bg-warning text-dark' }}">
                                        {{ $isTv ? 'TV Show' : 'Movie' }}
                                    </span>

                                </div>

                            </div>

                        </a>

                    </div>

                @endforeach

            </div>

            {{-- load more --}}
            @if($hasMorePages)

                <div class="text-center mt-5">

                    <button
                        wire:click="loadMore"
                        wire:loading.attr="disabled"
                        wire:target="loadMore"
                        class="btn btn-warning px-5"
                    >

                        <span wire:loading.remove wire:target="loadMore">
                            Load More
                        </span>

                        <span wire:loading wire:target="loadMore">
                            <span class="spinner-border spinner-border-sm me-2"></span>
                            Loading...
                        </span>

                    </button>

                </div>

            @endif

        @else

            <div class="text-center py-5">

                <i class="bi bi-film display-3 text-secondary"></i>

                <h4 class="mt-3">No results found</h4>

                <p class="text-secondary">
                    Try another search or change your filters.
                </p>

            </div>

        @endif

    </div>

</div>
