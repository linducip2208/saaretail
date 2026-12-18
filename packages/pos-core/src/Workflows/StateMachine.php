<?php

namespace SaasCore\PosCore\Workflows;

use RuntimeException;

final class StateMachine
{
    public function __construct(private readonly array $transitions, private readonly string $initial)
    {
    }

    public function initial(): string
    {
        return $this->initial;
    }

    public function assertTransition(string $from, string $to): void
    {
        if (! in_array($to, $this->transitions[$from] ?? [], true)) {
            throw new RuntimeException('INVALID_TRANSITION: '.$from.' -> '.$to);
        }
    }

    public function next(string $from, string $to): string
    {
        $this->assertTransition($from, $to);

        return $to;
    }
}
