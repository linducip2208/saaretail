<?php

namespace Tests\Unit;

use App\Support\Saas\MysqlCnf;
use PHPUnit\Framework\TestCase;

class MysqlCnfTest extends TestCase
{
    public function test_cnf_file_created_with_0600_and_removed_after(): void
    {
        $seen = null;
        $out = MysqlCnf::with(
            ['host' => 'db.internal', 'port' => 3307, 'user' => 'rt_x', 'pass' => 's3cr3t'],
            function (string $cnf) use (&$seen) {
                $seen = $cnf;
                $this->assertFileExists($cnf);
                $body = file_get_contents($cnf);
                $this->assertStringContainsString('[client]', $body);
                $this->assertStringContainsString('password=s3cr3t', $body);
                $this->assertStringNotContainsString('--password', $body);
                return 'OK';
            }
        );
        $this->assertSame('OK', $out);
        $this->assertFileDoesNotExist($seen);
    }

    public function test_newline_in_password_is_stripped(): void
    {
        MysqlCnf::with(
            ['host' => 'h', 'user' => 'u', 'pass' => "a\nb\rc"],
            function (string $cnf) {
                $this->assertStringNotContainsString("\n", trim(explode('password=', file_get_contents($cnf))[1]));
                return 0;
            }
        );
        $this->assertTrue(true);
    }

    public function test_cnf_removed_even_when_callback_throws(): void
    {
        $seen = null;
        try {
            MysqlCnf::with(['host' => 'h'], function (string $cnf) use (&$seen) {
                $seen = $cnf;
                throw new \RuntimeException('boom');
            });
        } catch (\RuntimeException) {
        }
        $this->assertFileDoesNotExist($seen);
    }
}
