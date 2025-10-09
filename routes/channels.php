<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::routes([
    'middleware' => ['web', 'auth'],
]);

// Example: authorize any authenticated user to join presence channels you use.
// Adjust these to your actual channels as needed.
Broadcast::channel('presence.*', function ($user) {
    return (bool) $user;
});

Broadcast::channel('private.*', function ($user) {
    return (bool) $user;
});


