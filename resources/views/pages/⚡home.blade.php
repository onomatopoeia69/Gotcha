<?php

use Livewire\Attributes\Layout;
use Livewire\Component;


new #[Layout('layouts::app')]
 class extends Component
{
    //
};
?>

   
<div>
    <section class="py-5">
        <h1 class="fw-bold">Welcome to CineVerse</h1>
        <p class="text-secondary">
            Discover movies, explore new releases, and find your next favorite film.
        </p>

        <a href="{{ route('explore') }}" wire:navigate class="btn btn-danger">
            Explore Movies
        </a>
    </section>

    <section class="mt-4">
        <h3 class="fw-bold mb-3">Trending Movies</h3>

        <div class="row">
            <div class="col-12 text-secondary">
                Your trending movies will appear here.
            </div>
        </div>
    </section>
</div>
