<?php

use App\Livewire\Menubar;
use Illuminate\Support\Facades\Route;

Route::get('/', Menubar::class)->name('home');
