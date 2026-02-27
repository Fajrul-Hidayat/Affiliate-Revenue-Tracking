<?php

use App\Http\Controllers\PostbackController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| The postback endpoint is placed here (not api.php) to:
|  1. Avoid CSRF middleware — ad networks POST/GET without CSRF tokens
|  2. Avoid Sanctum authentication — postback is server-to-server
|
| Secret validation is performed inside PostbackController::receive()
|
*/

Route::get('/', function () {
    return response()->json(['service' => 'Website API', 'version' => '1.0']);
});

// Public postback receiver — no auth, no CSRF
Route::get('/postback', [PostbackController::class, 'receive'])->name('postback.receive');
