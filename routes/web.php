<?php

use App\Modules\Core\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');

require __DIR__.'/settings.php';
