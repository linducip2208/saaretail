<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use SaasCore\Accounting\JournalLedger;

class AccountingEngineTest extends TestCase
{
    private \PDO $pdo;
    private JournalLedger $ledger;

    protected function setUp(): void
    {
        parent::setUp();
        require_once dirname(__DIR__, 2).'/packages/accounting/src/JournalLedger.php';
        $this->pdo = new \PDO('sqlite::memory:');
        $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('CREATE TABLE journal_entries (id INTEGER PRIMARY KEY AUTOINCREMENT, entry_date TEXT, reference TEXT, created_at TEXT)');
        $this->pdo->exec('CREATE TABLE journal_lines (id INTEGER PRIMARY KEY AUTOINCREMENT, entry_id INTEGER, account_code TEXT, branch_id INTEGER NULL, debit INTEGER, credit INTEGER, reversal_of INTEGER NULL)');
        $this->ledger = new JournalLedger($this->pdo);
    }

    public function test_balanced_sale_journal_and_trial_balance(): void
    {
        $entry = $this->ledger->post('2026-12-19', 'POS-001', [
            ['account_code' => '1001', 'debit' => 111000, 'branch_id' => 1],
            ['account_code' => '4001', 'credit' => 100000, 'branch_id' => 1],
            ['account_code' => '2101', 'credit' => 11000, 'branch_id' => 1],
        ]);
        $this->assertSame(111000, $entry['debit']);
        $this->assertSame(111000, $entry['credit']);
        $this->assertSame(111000, $this->ledger->balance('1001'));
        $this->assertSame(-100000, $this->ledger->balance('4001'));
        $this->assertSame(-11000, $this->ledger->balance('2101'));
        $this->assertSame(0, $this->ledger->balance('4001', 2));
        $tb = $this->ledger->trialBalance();
        $this->assertSame(111000, array_sum(array_column($tb, 'debit')));
        $this->assertSame(111000, array_sum(array_column($tb, 'credit')));
        $this->assertSame(0, array_sum(array_column($tb, 'balance')));
    }

    public function test_unbalanced_journal_rejected_without_partial_rows(): void
    {
        try {
            $this->ledger->post('2026-12-19', 'BAD-1', [
                ['account_code' => '1001', 'debit' => 1000],
                ['account_code' => '4001', 'credit' => 900],
            ]);
            $this->fail('Jurnal tidak seimbang harus ditolak.');
        } catch (\RuntimeException $e) {
            $this->assertSame('UNBALANCED_JOURNAL', $e->getMessage());
        }
        $this->assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM journal_entries')->fetchColumn());
        $this->assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM journal_lines')->fetchColumn());

        $this->expectException(\InvalidArgumentException::class);
        $this->ledger->post('2026-12-19', 'BAD-2', [
            ['account_code' => '1001', 'debit' => 1000, 'credit' => 1000],
            ['account_code' => '4001', 'credit' => 0, 'debit' => 0],
        ]);
    }

    public function test_reversal_creates_opposite_entry_and_zeros_balance(): void
    {
        $entry = $this->ledger->post('2026-12-19', 'SALE-1', [
            ['account_code' => '1001', 'debit' => 50000],
            ['account_code' => '4001', 'credit' => 50000],
        ]);
        $rev = $this->ledger->reverse($entry['entry_id'], '2026-12-19', 'REV-SALE-1');
        $this->assertSame(50000, $rev['debit']);
        $this->assertSame(0, $this->ledger->balance('1001'));
        $this->assertSame(0, $this->ledger->balance('4001'));
        $this->assertSame(2, (int) $this->pdo->query('SELECT COUNT(*) FROM journal_entries')->fetchColumn());
        $this->assertSame(2, (int) $this->pdo->query('SELECT COUNT(*) FROM journal_lines WHERE reversal_of IS NOT NULL')->fetchColumn());
        // Cannot reverse the reversal twice as original? reversing reversal returns original balance.
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('ENTRY_NOT_FOUND');
        $this->ledger->reverse(999999, '2026-12-19', 'NOPE');
    }
}
