<?php
use Illuminate\Support\Facades\Http;
use Livewire\Component;

new class extends Component
{
    public string $query = '';
    public array $results = [];

    public function updatedQuery(): void
    {
        $search = trim($this->query);

        if (strlen($search) < 2) {
            $this->results = [];
            return;
        }

        $response = Http::withToken(config('services.tmdb.token'))
            ->get('https://api.themoviedb.org/3/search/multi', [
                'query' => $search,
                'include_adult' => false,
                'language' => 'en-US',
                'page' => 1,
            ]);

        if ($response->failed()) {
            $this->results = [];
            return;
        }

        $this->results = collect($response->json('results', []))
            ->filter(fn ($item) =>
                in_array($item['media_type'] ?? '', ['movie', 'tv'])
            )
            ->take(8)
            ->values()
            ->all();
    }

    public function clearSearch(): void
    {
        $this->query = '';
        $this->results = [];
    }
};
?>

<?php
use Illuminate\Support\Facades\Http;
use Livewire\Component;

new class extends Component
{
    public string $query = '';
    public array $results = [];

    public function updatedQuery(): void
    {
        $search = trim($this->query);

        if (strlen($search) < 2) {
            $this->results = [];
            return;
        }

        $response = Http::withToken(config('services.tmdb.token'))
            ->get('https://api.themoviedb.org/3/search/multi', [
                'query' => $search,
                'include_adult' => false,
                'language' => 'en-US',
                'page' => 1,
            ]);

        if ($response->failed()) {
            $this->results = [];
            return;
        }

        $this->results = collect($response->json('results', []))
            ->filter(fn ($item) =>
                in_array($item['media_type'] ?? '', ['movie', 'tv'])
            )
            ->take(8)
            ->values()
            ->all();
    }

    public function clearSearch(): void
    {
        $this->query = '';
        $this->results = [];
    }
};
?>

<div class="gotcha-search-wrapper {{ request()->routeIs('explore') ? 'd-none' : '' }}" x-data>

    <form
        action="{{ route('explore') }}"
        method="GET"
        class="gotcha-search-form"
        role="search">

        <div class="gotcha-search-box">

            <i class="bi bi-search gotcha-search-icon"></i>

            <input
                type="search"
                name="search"
                wire:model.live.debounce.400ms="query"
                class="gotcha-search-input"
                placeholder="Search movies or TV shows..."
                autocomplete="off"
                aria-label="Search movies or TV shows"
            >

            {{-- Loading --}}
            <div
                wire:loading
                wire:target="query"
                class="gotcha-search-loading"
            >
                <span class="spinner-border spinner-border-sm"></span>
            </div>

            {{-- Clear --}}
            @if(strlen(trim($query)) > 0)
                <button
                    type="button"
                    wire:click="clearSearch"
                    class="gotcha-search-clear"
                    aria-label="Clear search"
                >
                    <i class="bi bi-x-lg"></i>
                </button>
            @endif

        </div>

    </form>


    {{-- SEARCH DROPDOWN --}}
    @if(strlen(trim($query)) >= 2)

        <div class="gotcha-search-results">

            @if(count($results) > 0)

                @foreach($results as $result)

                    @php
                        $isTv = ($result['media_type'] ?? '') === 'tv';

                        $title = $isTv
                            ? ($result['name'] ?? 'Untitled')
                            : ($result['title'] ?? 'Untitled');

                        $date = $isTv
                            ? ($result['first_air_date'] ?? '')
                            : ($result['release_date'] ?? '');

                        $detailsUrl = $isTv
                            ? route('series.show', $result['id'])
                            : route('movie.show', $result['id']);
                    @endphp


                    <a
                        href="{{ $detailsUrl }}"
                        wire:navigate
                        wire:click="clearSearch"
                        class="gotcha-search-result"
                    >

                        {{-- POSTER --}}
                        @if(!empty($result['poster_path']))

                            <img
                                src="https://image.tmdb.org/t/p/w92{{ $result['poster_path'] }}"
                                alt="{{ $title }}"
                                class="gotcha-result-poster"
                            >

                        @else

                            <div class="gotcha-result-no-poster">
                                <i class="bi bi-film"></i>
                            </div>

                        @endif


                        {{-- INFORMATION --}}
                        <div class="gotcha-result-info">

                            <div class="gotcha-result-title">
                                {{ $title }}
                            </div>

                            <div class="gotcha-result-meta">

                                {{ $date ? substr($date, 0, 4) : 'Unknown' }}

                                <span>•</span>

                                <span>
                                    {{ $isTv ? 'TV Show' : 'Movie' }}
                                </span>

                            </div>

                        </div>


                        {{-- ARROW --}}
                        <i class="bi bi-chevron-right gotcha-result-arrow"></i>

                    </a>

                @endforeach


                {{-- VIEW ALL --}}
                <a
                    href="{{ route('explore', ['search' => $query]) }}"
                    wire:navigate
                    class="gotcha-view-all"
                >
                    View all results

                    <i class="bi bi-arrow-right"></i>
                </a>


            @else

                {{-- NO RESULTS --}}
                <div class="gotcha-no-results">

                    <i class="bi bi-search"></i>

                    <span>
                        No movies or TV shows found.
                    </span>

                </div>

            @endif

        </div>

    @endif

</div>