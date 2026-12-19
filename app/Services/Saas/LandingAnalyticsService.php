<?php

namespace App\Services\Saas;

use App\Models\Saas\SaasLandingEvent;
use App\Models\Saas\SaasLead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Landing analytics: page view event + atribusi UTM/referrer/visitor pada lead.
 *
 * Tidak menyimpan IP mentah atau data pribadi tambahan; visitor id anonim
 * disimpan di cookie/localStorage dan dipakai untuk menghitung unique visitor.
 */
class LandingAnalyticsService
{
    public const COOKIE = 'saas_vid';

    /** @var list<string> */
    private const UTM_FIELDS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];

    /**
     * Sanitasi atribusi dari query/POST; field tidak valid tidak menggagalkan submit lead.
     *
     * @return array<string,string|null>
     */
    public function attribution(Request $request): array
    {
        $out = [];
        $limits = [
            'utm_source' => 120, 'utm_medium' => 120, 'utm_campaign' => 160,
            'utm_term' => 160, 'utm_content' => 160, 'referrer' => 500, 'landing_page' => 255,
        ];
        foreach ($limits as $key => $max) {
            $out[$key] = $this->clean((string) $request->input($key, ''), $max);
        }
        $out['visitor_id'] = $this->visitorId($request);

        return $out;
    }

    /**
     * Catat page_view dan kembalikan visitor id yang dipakai.
     */
    public function recordPageView(Request $request, string $path): string
    {
        $attr = $this->attribution($request);
        $visitorId = (string) $attr['visitor_id'];

        try {
            SaasLandingEvent::create(array_merge($attr, [
                'visitor_id' => $visitorId,
                'event' => 'page_view',
                'path' => $this->normalizePath($path),
                'url' => Str::limit($request->fullUrl(), 1000, ''),
            ]));
        } catch (\Throwable) {
            // Tabel analytics belum dimigrasi pada instalasi lama: Landing tetap tampil.
        }

        return $visitorId;
    }

    /** Catat event konversi lead_submit (dipanggil setelah lead tersimpan). */
    public function recordLeadSubmit(SaasLead $lead, Request $request, string $form): void
    {
        $fallback = $this->attribution($request);
        $source = [];
        foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'referrer', 'landing_page', 'visitor_id'] as $key) {
            $value = $lead->getAttribute($key);
            $source[$key] = ($value !== null && $value !== '') ? (string) $value : ($fallback[$key] ?? null);
        }

        try {
            SaasLandingEvent::create(array_merge($source, [
                'visitor_id' => (string) ($source['visitor_id'] ?: $this->visitorId($request)),
                'event' => 'lead_submit',
                'path' => $this->normalizePath((string) ($source['landing_page'] ?: $request->path())),
                'url' => Str::limit($request->fullUrl(), 1000, ''),
                'lead_id' => $lead->getKey(),
                'meta' => $form,
            ]));
        } catch (\Throwable) {
            // Analytics opsional: kegagalan pencatatan tidak membatalkan lead.
        }
    }

    public function visitorId(Request $request): string
    {
        $fromInput = $this->validVisitorId((string) $request->input('visitor_id', ''));
        if ($fromInput !== null) {
            $this->queueVisitorCookie($request, $fromInput);

            return $fromInput;
        }

        $fromCookie = $this->validVisitorId((string) $request->cookie(self::COOKIE, ''));
        if ($fromCookie !== null) {
            return $fromCookie;
        }

        $visitorId = (string) Str::uuid();
        $this->queueVisitorCookie($request, $visitorId);

        return $visitorId;
    }

    private function queueVisitorCookie(Request $request, string $visitorId): void
    {
        try {
            Cookie::queue(cookie(
                self::COOKIE,
                $visitorId,
                60 * 24 * 180,
                '/',
                null,
                $request->isSecure(),
                false, // dapat dibaca JS untuk attribution localStorage
                false,
                'lax'
            ));
        } catch (\Throwable) {
            // Console/test tanpa cookie jar tetap aman.
        }
    }

    private function validVisitorId(string $value): ?string
    {
        $value = trim($value);
        if ($value === '' || strlen($value) > 64 || ! preg_match('/^[A-Za-z0-9._-]+$/', $value)) {
            return null;
        }

        return $value;
    }

    private function clean(string $value, int $max): ?string
    {
        $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? '';
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        return Str::limit($value, $max, '');
    }

    private function normalizePath(string $path): string
    {
        $path = trim($path);
        if ($path === '' || $path === '/') {
            return '/';
        }

        return '/'.ltrim($path, '/');
    }
}
