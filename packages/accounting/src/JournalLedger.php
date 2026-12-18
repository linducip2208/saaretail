<?php

namespace SaasCore\Accounting;

use PDO;
use RuntimeException;

/**
 * Double-entry accounting ledger: jurnal seimbang (debit=credit), immutable entry,
 * reversal (bukan edit/hapus), trial balance. Nominal integer minor unit.
 */
final class JournalLedger
{
    public function __construct(private readonly PDO $pdo) {}

    /**
     * @param array<int,array{account_code:string,debit?:int,credit?:int,branch_id?:int}> $lines
     * @return array{entry_id:int, reference:string, debit:int, credit:int}
     */
    public function post(string $entryDate, string $reference, array $lines): array
    {
        if ($lines === []) {
            throw new \InvalidArgumentException('Jurnal wajib memiliki minimal 1 baris.');
        }
        $debit = 0;
        $credit = 0;
        foreach ($lines as $line) {
            $d = (int) ($line['debit'] ?? 0);
            $c = (int) ($line['credit'] ?? 0);
            if ($d < 0 || $c < 0 || ($d === 0 && $c === 0) || ($d > 0 && $c > 0)) {
                throw new \InvalidArgumentException('Baris jurnal harus salah satu debit atau credit > 0.');
            }
            if (empty($line['account_code'])) {
                throw new \InvalidArgumentException('Account code wajib.');
            }
            $debit += $d;
            $credit += $c;
        }
        if ($debit !== $credit) {
            throw new RuntimeException('UNBALANCED_JOURNAL');
        }
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('INSERT INTO journal_entries (entry_date, reference, created_at) VALUES (?,?,?)')
                ->execute([$entryDate, $reference, gmdate('Y-m-d H:i:s')]);
            $entryId = (int) $this->pdo->lastInsertId();
            foreach ($lines as $line) {
                $this->pdo->prepare('INSERT INTO journal_lines (entry_id, account_code, branch_id, debit, credit) VALUES (?,?,?,?,?)')
                    ->execute([$entryId, $line['account_code'], $line['branch_id'] ?? null, (int) ($line['debit'] ?? 0), (int) ($line['credit'] ?? 0)]);
            }
            $this->pdo->commit();

            return ['entry_id' => $entryId, 'reference' => $reference, 'debit' => $debit, 'credit' => $credit];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function reverse(int $entryId, string $date, string $reference): array
    {
        $stmt = $this->pdo->prepare('SELECT account_code, branch_id, debit, credit FROM journal_lines WHERE entry_id = ? AND reversal_of IS NULL');
        $stmt->execute([$entryId]);
        $lines = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($lines === []) {
            throw new RuntimeException('ENTRY_NOT_FOUND');
        }
        $reversed = [];
        foreach ($lines as $l) {
            $reversed[] = ['account_code' => $l['account_code'], 'branch_id' => $l['branch_id'] ?? null,
                'debit' => (int) $l['credit'], 'credit' => (int) $l['debit']];
        }
        $result = $this->post($date, $reference, $reversed);
        $this->pdo->prepare('UPDATE journal_lines SET reversal_of = ? WHERE entry_id = ?')->execute([$entryId, $result['entry_id']]);

        return $result;
    }

    public function balance(string $accountCode, ?int $branchId = null): int
    {
        $sql = 'SELECT COALESCE(SUM(debit),0) - COALESCE(SUM(credit),0) FROM journal_lines WHERE account_code = ?';
        $params = [$accountCode];
        if ($branchId !== null) {
            $sql .= ' AND branch_id = ?';
            $params[] = $branchId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /** @return array<int,array{account_code:string,debit:int,credit:int,balance:int}> */
    public function trialBalance(): array
    {
        $rows = $this->pdo->query('SELECT account_code, COALESCE(SUM(debit),0) d, COALESCE(SUM(credit),0) c FROM journal_lines GROUP BY account_code ORDER BY account_code')->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn ($r) => ['account_code' => $r['account_code'], 'debit' => (int) $r['d'],
            'credit' => (int) $r['c'], 'balance' => (int) $r['d'] - (int) $r['c']], $rows);
    }
}
