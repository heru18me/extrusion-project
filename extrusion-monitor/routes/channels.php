<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('machine.{machineId}', function ($user, $machineId) {
    return $user !== null;
}, ['guards' => ['sanctum', 'web']]);
