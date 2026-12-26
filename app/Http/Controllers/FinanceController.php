<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\BankStatement;
use App\Models\Budget;
use App\Models\CompanyAsset;
use App\Models\Customer;
use App\Models\CustomerDeposit;
use App\Models\ExchangeRate;
use App\Models\Expense;
use App\Models\Installment;
use App\Models\JournalEntry;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * CRUD Tillora untuk modul Finance (akun, jurnal, biaya, anggaran,
 * aset, bank, kurs, cicilan, deposit). Satu pola untuk semua:
 * form blade + gate create/edit/delete-finance + guard relasi.
 */
class FinanceController extends Controller
{
    private function need(string $perm): void
    {
        abort_unless(auth()->user()?->hasPermission($perm), 403, 'Anda tidak memiliki akses.');
    }

    // ── Akun perkiraan ──────────────────────────────────────────

    public function accountCreate()
    {
        $this->need('create-finance');

        return view('app.pages.finance-account-form', [
            'account' => new Account(['active' => true, 'normal_balance' => 'debit']),
            'parents' => Account::orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    private function accountData(Request $request, mixed $ignoreId = null): array
    {
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:accounts,code' . ($ignoreId ? ',' . $ignoreId : ''),
            'name' => 'required|string|max:255',
            'type' => 'required|in:asset,liability,equity,revenue,expense,cogs',
            'parent_id' => 'nullable|exists:accounts,id',
            'normal_balance' => 'required|in:debit,credit',
            'description' => 'nullable|string|max:1000',
            'active' => 'nullable|boolean',
            'is_locked' => 'nullable|boolean',
        ]);

        if ($ignoreId && (int) ($data['parent_id'] ?? 0) === (int) $ignoreId) {
            abort(422, 'Akun tidak bisa menjadi induk dirinya sendiri.');
        }
        $data['active'] = $request->boolean('active', true);
        $data['is_locked'] = $request->boolean('is_locked');

        return $data;
    }

    public function accountStore(Request $request)
    {
        $this->need('create-finance');

        Account::create($this->accountData($request));

        return redirect('/app/accounts')->with('success', 'Akun dibuat.');
    }

    public function accountEdit(Account $account)
    {
        $this->need('edit-finance');

        return view('app.pages.finance-account-form', [
            'account' => $account,
            'parents' => Account::where('id', '!=', $account->id)->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function accountUpdate(Request $request, Account $account)
    {
        $this->need('edit-finance');

        $account->update($this->accountData($request, $account->id));

        return redirect('/app/accounts')->with('success', 'Akun disimpan.');
    }

    public function accountDestroy(Account $account)
    {
        $this->need('delete-finance');

        if ($account->is_locked) {
            return back()->withErrors(['account' => 'Akun terkunci (sistem) tidak bisa dihapus.']);
        }
        if ($account->children()->exists()) {
            return back()->withErrors(['account' => "Akun dipakai sebagai induk {$account->children()->count()} akun — pindahkan dulu."]);
        }
        if ($account->journalItems()->exists()) {
            return back()->withErrors(['account' => "Akun sudah dipakai {$account->journalItems()->count()} baris jurnal — nonaktifkan saja."]);
        }
        $account->delete();

        return redirect('/app/accounts')->with('success', 'Akun dihapus.');
    }

    // ── Jurnal umum (header + baris, harus seimbang) ─────────────

    public function journalCreate()
    {
        $this->need('create-finance');

        return view('app.pages.finance-journal-form', [
            'entry' => new JournalEntry(['journal_date' => now(), 'status' => 'draft']),
            'accounts' => Account::where('active', true)->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    /**
     * @return array{header: array, items: array<array>}
     */
    private function journalData(Request $request): array
    {
        $data = $request->validate([
            'journal_date' => 'required|date',
            'description' => 'required|string|max:1000',
            'items' => 'required|array|min:2',
            'items.*.account_id' => 'required|exists:accounts,id',
            'items.*.description' => 'nullable|string|max:500',
            'items.*.debit' => 'required|numeric|min:0',
            'items.*.credit' => 'required|numeric|min:0',
        ]);

        $items = collect($data['items'])
            ->map(fn ($r) => [
                'account_id' => (int) $r['account_id'],
                'description' => $r['description'] ?? null,
                'debit' => (float) $r['debit'],
                'credit' => (float) $r['credit'],
            ])
            ->filter(fn ($r) => $r['debit'] > 0 || $r['credit'] > 0)
            ->values();

        if ($items->count() < 2) {
            abort(422, 'Jurnal butuh minimal 2 baris berisi (1 debit + 1 kredit).');
        }
        foreach ($items as $r) {
            if ($r['debit'] > 0 && $r['credit'] > 0) {
                abort(422, 'Satu baris tidak boleh berisi debit DAN kredit sekaligus.');
            }
        }
        $td = $items->sum('debit');
        $tc = $items->sum('credit');
        if ($td <= 0 || abs($td - $tc) > 0.009) {
            abort(422, 'Total debit (' . number_format($td, 0, ',', '.') . ') harus sama dengan total kredit (' . number_format($tc, 0, ',', '.') . ').');
        }

        return [
            'header' => ['journal_date' => $data['journal_date'], 'description' => $data['description']],
            'items' => $items->all(),
        ];
    }

    public function journalStore(Request $request)
    {
        $this->need('create-finance');
        $data = $this->journalData($request);

        DB::transaction(function () use ($data) {
            $entry = JournalEntry::create($data['header'] + [
                'journal_number' => JournalEntry::generateNextNumber(true),
                'status' => 'draft',
                'created_by' => auth()->id(),
            ]);
            $entry->items()->createMany($data['items']);
        });

        return redirect('/app/journal-entries')->with('success', 'Jurnal dibuat sebagai draft.');
    }

    public function journalEdit(JournalEntry $journal)
    {
        $this->need('edit-finance');
        abort_if($journal->status !== 'draft', 422, 'Hanya jurnal draft yang bisa diubah.');

        $journal->load('items');

        return view('app.pages.finance-journal-form', [
            'entry' => $journal,
            'accounts' => Account::where('active', true)->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function journalUpdate(Request $request, JournalEntry $journal)
    {
        $this->need('edit-finance');
        abort_if($journal->status !== 'draft', 422, 'Hanya jurnal draft yang bisa diubah.');
        $data = $this->journalData($request);

        DB::transaction(function () use ($journal, $data) {
            $journal->update($data['header']);
            $journal->items()->delete();
            $journal->items()->createMany($data['items']);
        });

        return redirect('/app/journal-entries')->with('success', 'Jurnal disimpan.');
    }

    public function journalDestroy(JournalEntry $journal)
    {
        $this->need('delete-finance');
        abort_if($journal->status !== 'draft', 422, 'Hanya jurnal draft yang bisa dihapus (yang sudah posting di-void).');

        DB::transaction(function () use ($journal) {
            $journal->items()->delete();
            $journal->delete();
        });

        return redirect('/app/journal-entries')->with('success', 'Jurnal draft dihapus.');
    }

    public function journalPost(JournalEntry $journal)
    {
        $this->need('edit-finance');
        abort_if($journal->status !== 'draft', 422, 'Hanya jurnal draft yang bisa diposting.');

        $journal->update(['status' => 'posted', 'posted_by' => auth()->id(), 'posted_at' => now()]);

        return redirect('/app/journal-entries')->with('success', "Jurnal {$journal->journal_number} diposting.");
    }

    public function journalVoid(JournalEntry $journal)
    {
        $this->need('edit-finance');
        abort_if($journal->status !== 'posted', 422, 'Hanya jurnal posted yang bisa di-void.');

        $journal->update(['status' => 'voided']);

        return redirect('/app/journal-entries')->with('success', "Jurnal {$journal->journal_number} di-void.");
    }

    public const EXPENSE_CATEGORIES = ['operasional', 'utilities', 'sewa', 'gaji', 'marketing', 'maintenance', 'lainnya'];

    // ── Biaya operasional (auto-post jurnal saat dibuat) ──────────

    public function expenseCreate()
    {
        $this->need('create-finance');

        return view('app.pages.finance-expense-form', [
            'expense' => new Expense(['expense_date' => now()]),
            'outlets' => Outlet::where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function expenseData(Request $request): array
    {
        $data = $request->validate([
            'outlet_id' => 'required|exists:outlets,id',
            'category' => 'required|in:' . implode(',', self::EXPENSE_CATEGORIES),
            'amount' => 'required|numeric|min:1|max:999999999999',
            'expense_date' => 'required|date',
            'description' => 'required|string|max:1000',
            'reference_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:1000',
        ]);
        $this->authorizeOutlet($data['outlet_id'] ?? null);

        return $data;
    }

    public function expenseStore(Request $request)
    {
        $this->need('create-finance');

        Expense::create($this->expenseData($request) + ['user_id' => auth()->id()]);

        return redirect('/app/expenses')->with('success', 'Biaya dicatat (jurnal otomatis terposting bila akun tersedia).');
    }

    public function expenseEdit(Expense $expense)
    {
        $this->need('edit-finance');

        return view('app.pages.finance-expense-form', [
            'expense' => $expense,
            'outlets' => Outlet::where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function expenseUpdate(Request $request, Expense $expense)
    {
        $this->need('edit-finance');

        $expense->update($this->expenseData($request));

        return redirect('/app/expenses')->with('success', 'Biaya disimpan.');
    }

    public function expenseDestroy(Expense $expense)
    {
        $this->need('delete-finance');
        $expense->delete();

        return redirect('/app/expenses')->with('success', 'Biaya dihapus (jurnal yang sudah terposting tidak ikut terhapus).');
    }

    // ── Anggaran (unik per outlet+tahun+bulan) ────────────────────

    public function budgetCreate()
    {
        $this->need('create-finance');

        return view('app.pages.finance-budget-form', [
            'budget' => new Budget(['year' => (int) now()->format('Y'), 'month' => (int) now()->format('n')]),
            'outlets' => Outlet::where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function budgetData(Request $request, mixed $ignoreId = null): array
    {
        $data = $request->validate([
            'outlet_id' => 'nullable|exists:outlets,id',
            'year' => 'required|integer|min:2020|max:2099',
            'month' => 'required|integer|min:1|max:12',
            'revenue_target' => 'required|numeric|min:0',
            'expense_limit' => 'required|numeric|min:0',
        ]);

        $uniqueYear = Rule::unique('budgets', 'year')->where(fn ($q) => $q
            ->where('outlet_id', $data['outlet_id'])
            ->where('month', $data['month']));
        if ($ignoreId) {
            $uniqueYear->ignore($ignoreId);
        }
        $request->validate(['year' => $uniqueYear]);
        $this->authorizeOutlet($data['outlet_id'] ?? null, false);

        return $data;
    }

    public function budgetStore(Request $request)
    {
        $this->need('create-finance');

        Budget::create($this->budgetData($request) + ['actual_revenue' => 0, 'actual_expense' => 0]);

        return redirect('/app/budgets')->with('success', 'Anggaran dibuat.');
    }

    public function budgetEdit(Budget $budget)
    {
        $this->need('edit-finance');

        return view('app.pages.finance-budget-form', [
            'budget' => $budget,
            'outlets' => Outlet::where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function budgetUpdate(Request $request, Budget $budget)
    {
        $this->need('edit-finance');

        $budget->update($this->budgetData($request, $budget->id));

        return redirect('/app/budgets')->with('success', 'Anggaran disimpan.');
    }

    public function budgetDestroy(Budget $budget)
    {
        $this->need('delete-finance');
        $budget->delete();

        return redirect('/app/budgets')->with('success', 'Anggaran dihapus.');
    }

    public const RATE_CURRENCIES = ['USD', 'SGD', 'MYR', 'EUR', 'GBP', 'JPY', 'AUD', 'CNY', 'HKD', 'THB'];

    // ── Kurs mata uang ────────────────────────────────────────────

    public function rateCreate()
    {
        $this->need('create-finance');

        return view('app.pages.finance-rate-form', ['rate' => new ExchangeRate(['effective_date' => now()])]);
    }

    private function rateData(Request $request, mixed $ignoreId = null): array
    {
        $data = $request->validate([
            'currency' => 'required|in:' . implode(',', self::RATE_CURRENCIES),
            'rate' => 'required|numeric|min:0',
            'effective_date' => 'required|date',
        ]);

        $unique = Rule::unique('exchange_rates', 'currency')->where(fn ($q) => $q->where('effective_date', $data['effective_date']));
        if ($ignoreId) {
            $unique->ignore($ignoreId);
        }
        $request->validate(['currency' => $unique]);

        return $data;
    }

    public function rateStore(Request $request)
    {
        $this->need('create-finance');

        ExchangeRate::create($this->rateData($request));

        return redirect('/app/exchange-rates')->with('success', 'Kurs ditambahkan.');
    }

    public function rateEdit(ExchangeRate $rate)
    {
        $this->need('edit-finance');

        return view('app.pages.finance-rate-form', ['rate' => $rate]);
    }

    public function rateUpdate(Request $request, ExchangeRate $rate)
    {
        $this->need('edit-finance');

        $rate->update($this->rateData($request, $rate->id));

        return redirect('/app/exchange-rates')->with('success', 'Kurs disimpan.');
    }

    public function rateDestroy(ExchangeRate $rate)
    {
        $this->need('delete-finance');
        $rate->delete();

        return redirect('/app/exchange-rates')->with('success', 'Kurs dihapus.');
    }

    public function rateSync()
    {
        $this->need('create-finance');
        try {
            $result = app(\App\Services\ExchangeRateSyncService::class)->sync();
        } catch (\RuntimeException $e) {
            return redirect('/app/exchange-rates')->withErrors(['sync' => $e->getMessage()]);
        }

        return redirect('/app/exchange-rates')->with('success', 'Kurs tersinkron (provider '.$result['provider'].'): '.$result['count'].' mata uang ('.implode(', ', array_keys($result['saved'])).').');
    }

    public const ASSET_CATEGORIES = ['equipment', 'furniture', 'vehicle', 'building', 'it'];
    public const ASSET_STATUSES = ['active', 'maintenance', 'disposed'];

    // ── Aset perusahaan ───────────────────────────────────────────

    public function assetCreate()
    {
        $this->need('create-finance');

        return view('app.pages.finance-asset-form', [
            'asset' => new CompanyAsset(['status' => 'active', 'useful_life_months' => 48]),
            'outlets' => Outlet::where('active', true)->orderBy('name')->get(['id', 'name']),
            'users' => User::where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function assetData(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'outlet_id' => 'required|exists:outlets,id',
            'category' => 'required|in:' . implode(',', self::ASSET_CATEGORIES),
            'purchase_date' => 'required|date',
            'purchase_value' => 'required|numeric|min:0',
            'salvage_value' => 'nullable|numeric|min:0',
            'useful_life_months' => 'required|integer|min:1|max:600',
            'status' => 'required|in:' . implode(',', self::ASSET_STATUSES),
            'location' => 'nullable|string|max:255',
            'assigned_to' => 'nullable|exists:users,id',
            'notes' => 'nullable|string|max:1000',
        ]);
        $this->authorizeOutlet($data['outlet_id'] ?? null);

        return $data;
    }

    private function nextAssetCode(): string
    {
        $prefix = 'AST-' . now()->format('Ymd') . '-';
        $last = CompanyAsset::where('asset_code', 'like', $prefix . '%')
            ->orderByRaw('LENGTH(asset_code) DESC, asset_code DESC')
            ->value('asset_code');
        $num = $last ? (int) substr($last, strlen($prefix)) + 1 : 1;

        return $prefix . str_pad((string) $num, 4, '0', STR_PAD_LEFT);
    }

    public function assetStore(Request $request)
    {
        $this->need('create-finance');
        $data = $this->assetData($request);
        $data['salvage_value'] = $data['salvage_value'] ?? 0;

        $asset = CompanyAsset::create($data + [
            'asset_code' => $this->nextAssetCode(),
            'current_value' => $data['purchase_value'],
            'monthly_depreciation' => $data['useful_life_months'] > 0
                ? round(($data['purchase_value'] - $data['salvage_value']) / $data['useful_life_months'], 2)
                : 0,
        ]);

        return redirect('/app/company-assets')->with('success', "Aset {$asset->asset_code} dibuat.");
    }

    public function assetEdit(CompanyAsset $asset)
    {
        $this->need('edit-finance');

        return view('app.pages.finance-asset-form', [
            'asset' => $asset,
            'outlets' => Outlet::where('active', true)->orderBy('name')->get(['id', 'name']),
            'users' => User::where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function assetUpdate(Request $request, CompanyAsset $asset)
    {
        $this->need('edit-finance');

        $asset->update($this->assetData($request));

        return redirect('/app/company-assets')->with('success', 'Aset disimpan.');
    }

    public function assetDestroy(CompanyAsset $asset)
    {
        $this->need('delete-finance');
        if ($asset->maintenances()->exists()) {
            return back()->withErrors(['asset' => "Aset punya {$asset->maintenances()->count()} riwayat perawatan — tidak bisa dihapus."]);
        }
        $asset->delete();

        return redirect('/app/company-assets')->with('success', 'Aset dihapus.');
    }

    public const DEPOSIT_TYPES = ['topup', 'deduct', 'refund'];

    // ── Deposit pelanggan (saldo ikut terkoreksi) ─

    public function depositCreate()
    {
        $this->need('create-finance');

        return view('app.pages.finance-deposit-form', [
            'customers' => Customer::where('active', true)->orderBy('name')->get(['id', 'name']),
            'outlets' => Outlet::where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function depositStore(Request $request)
    {
        $this->need('create-finance');

        $data = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'outlet_id' => 'required|exists:outlets,id',
            'type' => 'required|in:' . implode(',', self::DEPOSIT_TYPES),
            'amount' => 'required|numeric|min:1|max:999999999999',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:1000',
        ]);
        $this->authorizeOutlet($data['outlet_id'] ?? null);

        $deposit = DB::transaction(function () use ($data) {
            $customer = Customer::lockForUpdate()->findOrFail($data['customer_id']);
            if ($data['type'] === 'topup') {
                $customer->deposit_balance += $data['amount'];
            } else {
                $customer->deposit_balance -= $data['amount'];
            }
            $customer->save();

            return CustomerDeposit::create($data + [
                'user_id' => auth()->id(),
                'balance_after' => $customer->deposit_balance,
            ]);
        });

        return redirect('/app/customer-deposits')->with('success', "Deposit {$deposit->type} Rp " . number_format($data['amount'], 0, ',', '.') . ' tercatat.');
    }

    // ── Cicilan (header + jadwal angsuran) ────────────────────────

    public function installmentCreate()
    {
        $this->need('create-finance');

        return view('app.pages.finance-installment-form', [
            'orders' => Order::orderByDesc('id')->limit(200)->get(['id', 'order_number']),
        ]);
    }

    public function installmentStore(Request $request)
    {
        $this->need('create-finance');

        $data = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'installment_number' => 'required|integer|min:1',
            'amount' => 'required|numeric|min:1',
            'due_date' => 'required|date',
            'paid_date' => 'nullable|date',
            'status' => 'required|in:pending,paid,overdue',
            'schedules' => 'nullable|array',
            'schedules.*.due_date' => 'required_with:schedules|date',
            'schedules.*.amount' => 'required_with:schedules|numeric|min:1',
        ]);
        $schedules = collect($data['schedules'] ?? [])
            ->filter(fn ($s) => ! empty($s['due_date']) && (float) ($s['amount'] ?? 0) > 0)
            ->values();

        DB::transaction(function () use ($data, $schedules) {
            $inst = Installment::create([
                'order_id' => $data['order_id'],
                'installment_number' => $data['installment_number'],
                'amount' => $data['amount'],
                'due_date' => $data['due_date'],
                'paid_date' => $data['paid_date'] ?? null,
                'status' => $data['status'],
            ]);
            $seq = 1;
            foreach ($schedules as $s) {
                $inst->schedules()->create([
                    'sequence' => $seq++,
                    'due_date' => $s['due_date'],
                    'amount' => $s['amount'],
                    'status' => 'pending',
                ]);
            }
        });

        return redirect('/app/installments')->with('success', 'Cicilan dibuat.');
    }

    // ── Impor mutasi bank (CSV) ───────────────────────────────────

    public function bankImportCreate()
    {
        $this->need('create-finance');

        return view('app.pages.finance-bank-import-form', [
            'outlets' => Outlet::where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function bankImportStore(Request $request)
    {
        $this->need('create-finance');

        $data = $request->validate([
            'outlet_id' => 'required|exists:outlets,id',
            'bank_name' => 'required|string|max:255',
            'account_number' => 'required|string|max:100',
            'file' => 'required|file|mimes:csv,txt|max:5120',
        ]);
        $this->authorizeOutlet($data['outlet_id'] ?? null);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $imported = 0;
        $skipped = 0;
        $failed = 0;
        $first = true;
        while (($row = fgetcsv($handle)) !== false) {
            if ($first) {
                $first = false;
                $joined = strtolower(implode(' ', $row));
                if (str_contains($joined, 'tanggal') || str_contains($joined, 'date') || str_contains($joined, 'deskripsi')) {
                    continue; // baris header
                }
            }
            // Kolom: tanggal, deskripsi, referensi?, debit, kredit, saldo?
            $row = array_map('trim', $row);
            if (count($row) < 3) {
                $failed++;
                continue;
            }
            try {
                $date = date_create($row[0]) ?: null;
                $desc = $row[1] ?? '';
                $ref = $row[2] ?? null;
                $debit = (float) str_replace([',', ' '], '', $row[3] ?? 0);
                $credit = (float) str_replace([',', ' '], '', $row[4] ?? 0);
                $balance = isset($row[5]) && $row[5] !== '' ? (float) str_replace([',', ' '], '', $row[5]) : null;
                if (! $date || $desc === '' || ($debit <= 0 && $credit <= 0)) {
                    $failed++;
                    continue;
                }
                $exists = BankStatement::where('outlet_id', $data['outlet_id'])
                    ->where('bank_name', $data['bank_name'])
                    ->where('account_number', $data['account_number'])
                    ->whereDate('transaction_date', $date->format('Y-m-d'))
                    ->where('description', $desc)
                    ->where('debit', $debit)->where('credit', $credit)
                    ->exists();
                if ($exists) {
                    $skipped++;
                    continue;
                }
                BankStatement::create([
                    'outlet_id' => $data['outlet_id'],
                    'bank_name' => $data['bank_name'],
                    'account_number' => $data['account_number'],
                    'transaction_date' => $date->format('Y-m-d'),
                    'description' => $desc,
                    'reference' => $ref ?: null,
                    'debit' => $debit,
                    'credit' => $credit,
                    'balance' => $balance,
                    'is_matched' => false,
                ]);
                $imported++;
            } catch (\Throwable $e) {
                $failed++;
            }
        }
        fclose($handle);

        return redirect('/app/bank-statements')->with(
            'success',
            "Impor selesai: {$imported} masuk, {$skipped} duplikat dilewati, {$failed} baris gagal."
        );
    }

    /** Tandai/batalkan kecocokan satu mutasi bank (rekonsiliasi manual). */
    public function bankStatementReconcile(Request $request, BankStatement $bankStatement)
    {
        $this->need('edit-finance');
        $this->authorizeOutlet($bankStatement->outlet_id);

        $data = $request->validate([
            'matched' => 'nullable|boolean',
            'matched_transaction_type' => 'nullable|string|max:50',
            'matched_transaction_id' => 'nullable|integer|min:1',
        ]);

        $matched = $request->has('matched') ? $request->boolean('matched') : ! $bankStatement->is_matched;
        $bankStatement->update([
            'is_matched' => $matched,
            'matched_transaction_type' => $matched ? ($data['matched_transaction_type'] ?? 'manual') : null,
            'matched_transaction_id' => $matched ? ($data['matched_transaction_id'] ?? null) : null,
        ]);

        return back()->with('success', $matched
            ? 'Mutasi bank ditandai sudah direkonsiliasi.'
            : 'Status rekonsiliasi mutasi bank dibatalkan.');
    }
}
