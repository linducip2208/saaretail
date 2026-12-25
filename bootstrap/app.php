<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(\App\Http\Middleware\RequestId::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->append(\App\Http\Middleware\RedirectManager::class);

        // Visitor id anonim landing (UUID acak, tanpa PII) dibaca JS untuk atribusi form.
        $middleware->encryptCookies(except: ['saas_vid']);

        // Gate lisensi paripurna: berjalan PALING AWAL untuk semua grup
        // (web, api). Prioritas di atas middleware auth: instalasi belum
        // pairing langsung diarahkan ke wizard walau belum login.
        $middleware->prepend(\App\Http\Middleware\RequirePair::class);
        // Resolusi tenant SaaS berjalan SEBELUM gate lisensi (prepend
        // terakhir = paling awal) agar request bertenant memakai langganan.
        $middleware->prepend(\App\Http\Middleware\Saas\ResolveTenant::class);
        $middleware->prependToPriorityList(
            \Illuminate\Auth\Middleware\Authenticate::class,
            \App\Http\Middleware\RequirePair::class,
        );

        $middleware->alias([
            'tenant.active' => \App\Http\Middleware\Saas\EnsureTenantActive::class,
            'saas.admin' => \App\Http\Middleware\Saas\EnsureSaasAdmin::class,
            'saas.can' => \App\Http\Middleware\Saas\EnsureSaasPermission::class,
            'saas.reseller' => \App\Http\Middleware\Saas\EnsureReseller::class,
            'saas.subscription' => \App\Http\Middleware\Saas\CheckSubscription::class,
            'throttle.core_api' => \App\Http\Middleware\Saas\ThrottleCoreApiKey::class,
        ]);

        // Penegakan tenant: hanya berpengaruh saat konteks tenant aktif
        // (central/instalasi tunggal lolos). Suspended → 404; langganan
        // mati → 402; data tidak dihapus.
        $middleware->append(\App\Http\Middleware\Saas\EnsureTenantActive::class);
        $middleware->append(\App\Http\Middleware\Saas\CheckSubscription::class);

        // API juga wajib lisensi (Flutter/POS mobile). Webhook dikecualikan
        // di dalam middleware agar callback pembayaran tidak menggantung.
        $middleware->api(prepend: [
            \App\Http\Middleware\RequirePairApi::class,
        ]);
        $middleware->api(append: [
            \App\Http\Middleware\Saas\EnforceApiQuota::class,
        ]);

        // Otoritas tenant sesi untuk request web (setelah StartSession):
        // sesi + membership tervalidasi. Berjalan setelah grup web.
        $middleware->web(append: [
            \App\Http\Middleware\Saas\EnsureTenantSession::class,
        ]);

        // Single UI Tillora: halaman /admin/* (GET) dialihkan ke /app/*.
        // Didaftarkan global (append) agar berjalan SETELAH RequirePair,
        // sehingga instalasi belum pairing tetap ke /__pair dulu.
        // Hanya GET/HEAD yang dialihkan; aksi POST (logout) tetap lolos.
        $middleware->append(\App\Http\Middleware\RedirectAdminToTillora::class);

        // Catatan: /pos/checkout tidak lagi di-exempt dari CSRF. Kedua pemanggil
        // (checkout langsung & PosOffline.syncQueue) sudah mengirim X-CSRF-TOKEN.
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Kuota SaaS: API/POS/JSON → 402 + code kuota (konsumsi Flutter);
        // web Tillora → kembali dengan pesan error.
        $exceptions->render(function (\App\Exceptions\Saas\QuotaExceededException $e, Request $request) {
            if ($request->is('api/*') || $request->is('pos/*') || $request->expectsJson()) {
                return response()->json(['message' => $e->getMessage(), 'code' => $e->quotaCode], 402);
            }
            return back()->withErrors(['quota' => $e->getMessage()]);
        });
        // Tamu yang membuka panel SaaS diarahkan ke login SaaS (bukan /login toko).
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, Request $request) {
            if ($request->is('saas*')) {
                return redirect()->guest('/saas/masuk');
            }
            return null;
        });        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->is('pos/*'),
        );

        // Jangan bocorkan SQL/stack trace ke client API.
        // Detail teknis tetap di log server beserta request-id.
        $exceptions->render(function (\Illuminate\Database\QueryException $e, Request $request) {
            if (! ($request->is('api/*') || $request->is('pos/*'))) {
                return null;
            }

            $rid = app()->bound('request_id') ? app('request_id') : null;
            \Illuminate\Support\Facades\Log::error('DB error: '.$e->getMessage(), [
                'request_id' => $rid,
                'user_id' => $request->user()?->id,
                'path' => $request->path(),
            ]);

            // Petakan error DB yang umum ke pesan ramah + status 422
            // (bukan 500) agar client tahu yang harus diperbaiki.
            $sqlState = (string) $e->getCode();
            $raw = $e->getMessage();

            if ($sqlState === '22003' || str_contains($raw, 'Out of range')) {
                return response()->json([
                    'message' => 'Angka yang dimasukkan terlalu besar (melebihi batas sistem). Perkecil nilainya lalu coba lagi.',
                    'code' => 'NUMBER_OUT_OF_RANGE',
                    'request_id' => $rid,
                ], 422);
            }

            if ($sqlState === '22001' || str_contains($raw, 'Data too long')) {
                return response()->json([
                    'message' => 'Teks yang dimasukkan terlalu panjang. Singkat lalu coba lagi.',
                    'code' => 'DATA_TOO_LONG',
                    'request_id' => $rid,
                ], 422);
            }

            if ($sqlState === '23000' && str_contains($raw, 'Duplicate entry')) {
                return response()->json([
                    'message' => 'Data duplikat: data yang sama sudah ada di sistem.',
                    'code' => 'DUPLICATE_ENTRY',
                    'request_id' => $rid,
                ], 422);
            }

            return response()->json([
                'message' => 'Terjadi gangguan database, coba lagi.',
                'code' => 'DB_ERROR',
                'request_id' => $rid,
            ], 500);
        });
    })->create();
