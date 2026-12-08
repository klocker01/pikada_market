<?php

use Illuminate\Support\Facades\Route;

/*
| The backend is API-only: the website itself is the React app in frontend/.
| Opening the backend's root URL in a browser just explains where to go.
*/
Route::get('/', fn () => response()->json([
    'app' => config('app.name').' API',
    'health' => url('/api/health'),
    'note' => 'Demo project for the Eneba internship assessment. Not affiliated with Eneba. No real payments.',
]));
