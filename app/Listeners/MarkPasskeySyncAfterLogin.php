<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Session;

class MarkPasskeySyncAfterLogin
{
    public function handle(Login $event): void
    {
        Session::put('passkey_sync_pending', true);
    }
}