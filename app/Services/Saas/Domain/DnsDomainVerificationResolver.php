<?php

namespace App\Services\Saas\Domain;

class DnsDomainVerificationResolver implements DomainVerificationResolver
{
    public function txtRecords(string $domain): array
    {
        try {
            $records = @dns_get_record($domain, DNS_TXT);
            if (! is_array($records)) {
                return [];
            }

            return array_values(array_filter(array_map(fn ($r) => (string) ($r['txt'] ?? ''), $records)));
        } catch (\Throwable) {
            return [];
        }
    }
}
