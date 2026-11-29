<?php

use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::landing')]
class extends Component
{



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

<div class="min-vh-100 py-5 px-3" style="background-color: #222222;">
    <div class="container" style="max-width: 960px;">

      
        <div class="d-flex justify-content-between align-items-center pb-4 mb-4 border-bottom border-secondary border-opacity-25">
            <span class="badge rounded-pill text-bg-warning text-dark fw-semibold px-3 py-2">
                <i class="bi bi-person-fill me-1"></i> Guest / Member
            </span>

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

        <!-- Header -->
        <div class="text-center mb-5">
            <span class="text-warning text-uppercase fw-bold small">Pick Your Poison</span>
            <h1 class="display-5 fw-bold text-white mt-1 mb-2">
                What do you wanna do today?
            </h1>
            <p class="text-secondary mx-auto mb-0" style="max-width: 540px;">
                Choose an activity below and hit Continue to jump straight in.
            </p>
        </div>

        <!-- Static Activity Cards -->
        <div class="row g-3 g-md-4" id="activityGrid">

           
            <div class="col-12 col-md-6 col-lg-4">
                <div class="activity-card card h-100 bg-dark border-secondary border-opacity-25 rounded-4 p-4 d-flex flex-column">
                    <div class="icon-box rounded-3 d-inline-flex align-items-center justify-content-center bg-black text-warning border border-secondary border-opacity-25 mb-3" style="width: 48px; height: 48px;">
                        <i class="bi bi-film fs-4"></i>
                    </div>
                    <h5 class="fw-bold text-white mb-1">Watch a Movie</h5>
                    <p class="text-secondary small mb-4">Stream curated films, cult classics, and hidden gems.</p>
                    <a href="{{ route('home') }}" wire:navigate class="btn btn-warning rounded-3 fw-semibold mt-auto w-100">
                        Continue <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>

         
            <div class="col-12 col-md-6 col-lg-4">
                <div class="activity-card card h-100 bg-dark border-secondary border-opacity-25 rounded-4 p-4 d-flex flex-column">
                    <div class="icon-box rounded-3 d-inline-flex align-items-center justify-content-center bg-black text-warning border border-secondary border-opacity-25 mb-3" style="width: 48px; height: 48px;">
                        <i class="bi bi-broadcast fs-4"></i>
                    </div>
                    <h5 class="fw-bold text-white mb-1">Radio Streaming</h5>
                    <p class="text-secondary small mb-4">24/7 underground stations, talk shows, and lo-fi beats.</p>
                    <a href="/radio" wire:navigate class="btn btn-warning rounded-3 fw-semibold mt-auto w-100">
                        Continue <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>

           
            <div class="col-12 col-md-6 col-lg-4">
                <div class="activity-card card h-100 bg-dark border-secondary border-opacity-25 rounded-4 p-4 d-flex flex-column">
                    <div class="icon-box rounded-3 d-inline-flex align-items-center justify-content-center bg-black text-warning border border-secondary border-opacity-25 mb-3" style="width: 48px; height: 48px;">
                        <i class="bi bi-book-half fs-4"></i>
                    </div>
                    <h5 class="fw-bold text-white mb-1">Read Comics & Manga</h5>
                    <p class="text-secondary small mb-4">English translations and raw Japanese issues.</p>
                    <a href="/comics" wire:navigate class="btn btn-warning rounded-3 fw-semibold mt-auto w-100">
                        Continue <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>

            
            <div class="col-12 col-md-6 col-lg-4">
                <div class="activity-card card h-100 bg-dark border-secondary border-opacity-25 rounded-4 p-4 d-flex flex-column">
                    <div class="icon-box rounded-3 d-inline-flex align-items-center justify-content-center bg-black text-warning border border-secondary border-opacity-25 mb-3" style="width: 48px; height: 48px;">
                        <i class="bi bi-newspaper fs-4"></i>
                    </div>
                    <h5 class="fw-bold text-white mb-1">Boring News</h5>
                    <p class="text-secondary small mb-4">Unfiltered headlines, tech feeds, and deep reads.</p>
                    <a href="/news" wire:navigate class="btn btn-warning rounded-3 fw-semibold mt-auto w-100">
                        Continue <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>

            
            <div class="col-12 col-md-6 col-lg-4">
                <div class="activity-card card h-100 bg-dark border-secondary border-opacity-25 rounded-4 p-4 d-flex flex-column">
                    <div class="icon-box rounded-3 d-inline-flex align-items-center justify-content-center bg-black text-warning border border-secondary border-opacity-25 mb-3" style="width: 48px; height: 48px;">
                        <i class="bi bi-controller fs-4"></i>
                    </div>
                    <h5 class="fw-bold text-white mb-1">Weird Sandbox</h5>
                    <p class="text-secondary small mb-4">Create a dinosaur, build a pyramid, and waste time.</p>
                    <a href="/sandbox" wire:navigate class="btn btn-warning rounded-3 fw-semibold mt-auto w-100">
                        Continue <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>

          
            <div class="col-12 col-md-6 col-lg-4">
                <div class="activity-card card h-100 bg-dark border-secondary border-opacity-25 rounded-4 p-4 d-flex flex-column">
                    <div class="icon-box rounded-3 d-inline-flex align-items-center justify-content-center bg-black text-warning border border-secondary border-opacity-25 mb-3" style="width: 48px; height: 48px;">
                        <i class="bi bi-shuffle fs-4"></i>
                    </div>
                    <h5 class="fw-bold text-white mb-1">Surprise Me</h5>
                    <p class="text-secondary small mb-4">Let the site pick something random for you.</p>
                    <a href="/explore" wire:navigate class="btn btn-warning rounded-3 fw-semibold mt-auto w-100">
                        Continue <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>

        </div>

    </div>

    <style>
        .activity-card {
            transition: transform 0.15s ease, border-color 0.15s ease;
        }
        .activity-card:hover {
            transform: translateY(-2px);
            border-color: rgba(255, 193, 7, 0.5) !important;
        }
    </style>
</div>