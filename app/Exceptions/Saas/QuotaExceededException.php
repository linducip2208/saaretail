<?php

namespace App\Exceptions\Saas;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Batas plan SaaS terlampaui (transaksi/storage bulanan).
 * Selalu 402 agar konsisten dengan penegakan langganan; kode kuota
 * membedakan dari SUBSCRIPTION_INACTIVE di klien (Flutter).
 */
class QuotaExceededException extends HttpException
{
    public const TRANSACTION = 'TRANSACTION_LIMIT_REACHED';

    public const STORAGE = 'STORAGE_LIMIT_REACHED';

    public const PRODUCT = 'PRODUCT_LIMIT_REACHED';

    public const DEVICE = 'DEVICE_LIMIT_REACHED';

    public function __construct(public readonly string $quotaCode, string $message)
    {
        parent::__construct(402, $message);
    }
}
