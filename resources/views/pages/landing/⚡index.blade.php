<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Layout('layouts::landing')]
class extends Component
{
    #[Validate('required')]
    public string $email = '';

    #[Validate('required')]
    public string $password = '';

    public bool $remember = false;

    public function login(): void
    {
        $this->validate();

        if (Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            session()->regenerate();
            $this->redirect('/poisons', navigate: true);
            return;
        }

        $this->addError('email', 'Invalid email or password.');
    }
};
?>

<div>
    <!-- Main Centered Hero Section -->
    <section id="bg1" class="hero-section d-flex flex-column justify-content-center align-items-center text-center px-3 py-5 min-vh-100 position-relative">
        <div class="container position-relative z-1" style="max-width: 860px;">

            <h1 class="display-2 fw-bold tracking-tight mb-3 text-white">
                Whaddaya want today?
                <br><span class="text-warning" id="rotatingWord">Watch a Movie?</span>
            </h1>

            <p class="lead text-secondary mb-4 mx-auto" style="max-width: 600px;">
                Pick your poison, my friend. The best things in this world aren't down the easy path—they're down the fucking brutal one.
            </p>

            <div class="prompt-box d-flex justify-content-center gap-3 mx-auto mb-5" style="max-width: 640px;">
                <button
                    id="exploreBtn"
                    type="button"
                    class="btn btn-warning rounded-4 px-4 py-2 fw-semibold"
                    data-bs-toggle="modal"
                    data-bs-target="#loginModal"
                >
                    Login
                </button>

                <button id="trapBtn" type="button" class="btn btn-success rounded-4 px-4 py-2 fw-semibold">
                    Login Without Credentials
                </button>
            </div>

        </div>
    </section>

    <!-- Login Modal -->
    <div wire:ignore.self class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-dark text-white border border-secondary border-opacity-25 rounded-4 shadow-lg">

                <div class="modal-header border-bottom border-secondary border-opacity-25 px-4 pt-4 pb-3">
                    <div>
                        <h5 class="modal-title fw-bold fs-4" id="loginModalLabel">Welcome back</h5>
                        <p class="text-secondary small mb-0">Sign in to pick your poison.</p>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form wire:submit="login">
                    <div class="modal-body px-4 py-4">

                        <!-- Email -->
                        <div class="mb-3">
                            <label for="loginEmail" class="form-label text-secondary small fw-semibold">Username</label>
                            <input
                                type="email"
                                id="loginEmail"
                                wire:model="email"
                                class="form-control bg-black text-white border-secondary border-opacity-50 rounded-3 py-2 @error('email') is-invalid @enderror"
                                placeholder="username"
                                required
                            >
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Password -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="loginPassword" class="form-label text-secondary small fw-semibold mb-0">Password</label>
                            </div>
                            <div class="input-group">
                                <input
                                    type="password"
                                    id="loginPassword"
                                    wire:model="password"
                                    class="form-control bg-black text-white border-secondary border-opacity-50 rounded-start-3 py-2 @error('password') is-invalid @enderror"
                                    placeholder="••••••••"
                                    required
                                >
                                <button
                                    type="button"
                                    id="togglePassword"
                                    class="btn btn-outline-secondary border-secondary border-opacity-50 rounded-end-3 text-secondary"
                                    tabindex="-1"
                                >
                                    Show
                                </button>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                     

                    </div>

                    <div class="modal-footer border-top border-secondary border-opacity-25 px-4 pb-4 pt-3 d-flex flex-column gap-2">
                        <button type="submit" class="btn btn-warning w-100 rounded-3 py-2 fw-semibold" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="login">Sign In</span>
                            <span wire:loading wire:target="login">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                Signing in...
                            </span>
                        </button>


                    </div>
                </form>

            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r134/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/vanta@latest/dist/vanta.dots.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let vantaEffect = null;
        let wordInterval = null;

        function initLandingPage() {
            const bgEl = document.querySelector('#bg1');
            if (bgEl && typeof VANTA !== 'undefined' && typeof VANTA.DOTS === 'function') {
                if (vantaEffect) {
                    vantaEffect.destroy();
                }

                vantaEffect = VANTA.DOTS({
                    el: bgEl,
                    THREE: window.THREE,
                    mouseControls: true,
                    touchControls: true,
                    gyroControls: false,
                    minHeight: 200.00,
                    minWidth: 200.00,
                    scale: 1.00,
                    scaleMobile: 1.00,
                    color: 0xffc107,
                    backgroundColor: 0x080808,
                    showLines: false
                });
            }

            const rotatingWord = document.getElementById('rotatingWord');
            const words = [
                'Radio Streaming?',
                'Create A Fucking Dinosaur?',
                'Watch and Read Boring News?',
                'Build a Pyramid?',
                'Read a Boring Comics?',
                'Read Boring Comics but in Japanese?',
                'Watch almost a Movie?'
            ];

            if (wordInterval) {
                clearInterval(wordInterval);
            }

            if (rotatingWord) {
                let wordIndex = 0;
                wordInterval = setInterval(() => {
                    wordIndex = (wordIndex + 1) % words.length;
                    rotatingWord.textContent = words[wordIndex];
                }, 2500);
            }

            const togglePassword = document.getElementById('togglePassword');
            const loginPassword = document.getElementById('loginPassword');
            if (togglePassword && loginPassword) {
                togglePassword.onclick = () => {
                    const isPassword = loginPassword.type === 'password';
                    loginPassword.type = isPassword ? 'text' : 'password';
                    togglePassword.textContent = isPassword ? 'Hide' : 'Show';
                };
            }

            const trapBtn = document.getElementById('trapBtn');
            if (trapBtn) {
                trapBtn.onclick = () => {
                    window.location.href = 'https://www.pornhub.com/view_video.php?viewkey=64ba5bd1d1662';
                };
            }
        }

        document.addEventListener('DOMContentLoaded', initLandingPage);
        document.addEventListener('livewire:navigated', initLandingPage);
    </script>
</div>
