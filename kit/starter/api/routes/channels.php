<?php

use Illuminate\Support\Facades\Broadcast;

// Private channel of one person (notifications). Plugins that broadcast more (chat, ...) register their channels in their own routes.
Broadcast::channel('users.{id}', fn ($user, $id) => (string) $user->id === (string) $id);
