<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /**
     * Pastikan user boleh menulis untuk outlet ini (anti tulis lintas outlet).
     * Dipakai semua store/update web /app/* yang menerima outlet_id.
     * Fail-closed: outlet kosong DITOLAK bila wajib ($required), karena
     * melewatkan field tidak boleh berarti lolos otorisasi.
     */
    protected function authorizeOutlet(mixed $outletId, bool $required = true): void
    {
        if ($outletId === null || $outletId === '' || (int) $outletId <= 0) {
            abort_if($required, 422, 'Outlet wajib dipilih.');
            return; // Outlet global memang diizinkan (mis. budget/kategori pusat).
        }
        $outletId = (int) $outletId;
        if ($outletId <= 0) {
            return;
        }
        $user = auth()->user();
        if ($user && ! in_array($outletId, $user->getAccessibleOutletIds(), true)) {
            abort(403, 'Anda tidak memiliki akses ke outlet ini.');
        }
    }

    /**
     * Outlet default untuk form cepat yang tidak memilih outlet:
     * outlet pertama yang boleh diakses user (bukan outlet pertama global).
     */
    protected function defaultOutletId(): int
    {
        $ids = auth()->user()?->getAccessibleOutletIds() ?? [];
        abort_if(empty($ids), 403, 'Tidak ada outlet yang dapat diakses.');

        return (int) $ids[0];
    }
}
