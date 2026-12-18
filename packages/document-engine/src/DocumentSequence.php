<?php

namespace SaasCore\DocumentEngine;

use PDO;

/** Penomoran dokumen immutable berurutan per scope (company/product/type/tahun). */
final class DocumentSequence
{
    public function __construct(private readonly PDO $pdo) {}

    public function next(string $scope, string $docType, string $prefix, ?int $year = null): string
    {
        $year ??= (int) gmdate('Y');
        if (! preg_match('/^[A-Za-z0-9_-]{2,60}$/', $scope) || ! preg_match('/^[A-Za-z0-9_-]{2,30}$/', $docType)) {
            throw new \InvalidArgumentException('Scope/jenis dokumen tidak valid.');
        }
        $this->pdo->beginTransaction();
        try {
            $find = $this->pdo->prepare('SELECT last_number FROM document_sequences WHERE scope=? AND doc_type=? AND year=?');
            $find->execute([$scope, $docType, $year]);
            $last = $find->fetchColumn();
            if ($last === false) {
                $next = 1;
                $this->pdo->prepare('INSERT INTO document_sequences (scope, doc_type, year, last_number) VALUES (?,?,?,?)')
                    ->execute([$scope, $docType, $year, $next]);
            } else {
                $next = (int) $last + 1;
                $this->pdo->prepare('UPDATE document_sequences SET last_number=? WHERE scope=? AND doc_type=? AND year=?')
                    ->execute([$next, $scope, $docType, $year]);
            }
            $this->pdo->commit();

            return sprintf('%s/%s/%04d', strtoupper($prefix), $year, $next);
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
