<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire; // <--- Ajouter cet import
use App\Http\Livewire\ReservationManager; // <--- Ajouter cet import
use App\Http\Livewire\RoomManager; // <--- Ajouter cet import

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Enregistrement explicite des composants Livewire
        Livewire::component('reservation-manager', ReservationManager::class);
        Livewire::component('room-manager', RoomManager::class);
    }
}