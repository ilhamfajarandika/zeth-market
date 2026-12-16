<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('melo:check-balance')->everyTenMinutes()->withoutOverlapping();

// Webhook supplier bisa tidak datang: order yang menggantung di Diproses dicek langsung ke supplier. Hanya membaca status.
Schedule::command('supplier:reconcile-orders')->everyTenMinutes()->withoutOverlapping();

// Retensi cek nickname 24 jam (SECURITY_RULES §13): baris cache kedaluwarsa dihapus, tidak hanya saat dibaca ulang.
Schedule::command('melo:prune-nickname-cache')->hourly()->withoutOverlapping();
