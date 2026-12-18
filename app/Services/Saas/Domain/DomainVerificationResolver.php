<?php

namespace App\Services\Saas\Domain;

interface DomainVerificationResolver
{
    /** @return array<int, string> TXT record values for the domain. */
    public function txtRecords(string $domain): array;
}
