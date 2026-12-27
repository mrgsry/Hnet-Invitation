<?php

use Illuminate\Support\Facades\Schedule;

// Pesanan pending yang lewat batas waktu → expired.
Schedule::command('orders:expire')->daily()->at('00:05');

// Undangan published yang lewat batas waktu → expired.
Schedule::command('invitations:expire')->daily()->at('00:10');

// Order assisted menunggu review customer > 24 jam → ditandai untuk diingatkan.
Schedule::command('works:remind')->daily()->at('09:00');
