<?php

use Illuminate\Support\Facades\Route;

require __DIR__.'/web/auth.php';
require __DIR__.'/web/companies.php';
require __DIR__.'/web/platform.php';

// Unknown addresses pass through the web middleware too, so the error page uses the visitor's language.
Route::fallback(fn () => abort(404));
