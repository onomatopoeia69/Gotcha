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

<div class="position-relative {{ request()->routeIs('explore') ? 'd-none' : 'active text-warning fw-bold' }}"
     style="min-width: 500px;"
     x-data>

    <form action="{{ route('explore') }}" method="GET"
          class="d-flex mt-3 mt-lg-0"
          role="search">

        <input
            type="search"
            name="search"
            wire:model.live.debounce.400ms="query"
            class="form-control text-warning me-2"
            placeholder="Search movies or TV shows..."
            autocomplete="off"
        >

          <div wire:loading wire:target="query"
                class="position-absolute end-0 mt-2 me-5 text-warning">
                <span class="spinner-border spinner-border-sm"></span>
            </div>
    </form>

  

    {{-- dropdown --}}
    @if(strlen(trim($query)) >= 2)
        <div
            class="position-absolute top-100 start-0 w-100 mt-2 bg-dark border border-secondary rounded shadow-lg overflow-auto"
            style="z-index: 1050; max-height: 450px;"
        >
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

                    <a href="{{ $detailsUrl }}"
                       wire:navigate
                       wire:click="clearSearch"
                       class="d-flex align-items-center gap-3 p-2 text-decoration-none text-light border-bottom border-secondary">

                        @if(!empty($result['poster_path']))
                            <img
                                src="https://image.tmdb.org/t/p/w92{{ $result['poster_path'] }}"
                                alt="{{ $title }}"
                                width="45"
                                height="65"
                                class="rounded object-fit-cover"
                            >
                        @else
                            <div class="bg-secondary rounded d-flex align-items-center justify-content-center"
                                 style="width:45px;height:65px;">
                                <i class="bi bi-image"></i>
                            </div>
                        @endif

                        <div class="flex-grow-1 overflow-hidden">
                            <div class="fw-semibold text-truncate">
                                {{ $title }}
                            </div>

                            <small class="text-secondary">
                                {{ $date ? substr($date, 0, 4) : 'Release date unknown' }}
                                ·
                                {{ $isTv ? 'TV Show' : 'Movie' }}
                            </small>
                        </div>

                        <i class="bi bi-chevron-right text-secondary"></i>
                    </a>

                @endforeach

                <a href="{{ route('explore', ['search' => $query]) }}"
                   class="d-block text-center text-warning text-decoration-none p-3">
                    View all results <i class="bi bi-arrow-right"></i>
                </a>

            @elseif(! $this->getErrorBag()->has('search'))
                <div class="p-3 text-center text-secondary">
                    No results found.
                </div>
            @endif
        </div>
    @endif

</div>
