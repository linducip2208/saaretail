# SAARETAIL ACCOUNTING SPECIFICATION

Double-entry: setiap jurnal wajib debit = credit (integer minor unit); jurnal finalized
immutable, koreksi lewat reversal entry; saldo akun per branch; trial balance; COGS/inventory
valuation direkonsiliasi dengan stock ledger; closed period tidak boleh diubah; seluruh aksi
sensitif masuk audit trail. Implementasi inti: `packages/accounting/src/JournalLedger.php` +
`AccountingEngineTest`; rencana COA/bank reconciliation/period closing UI ada di blueprint.
