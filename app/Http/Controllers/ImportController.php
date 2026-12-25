<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Data Import Wizard: impor massal produk & pelanggan dari CSV.
 * Aman: header dipetakan, baris invalid dilaporkan, duplikat dilewati,
 * maksimum baris dibatasi agar tidak memblokir request.
 */
class ImportController extends Controller
{
    private const MAX_ROWS = 2000;

    private function need(string $permission): void
    {
        abort_unless((bool) auth()->user()?->hasPermission($permission), 403, 'Anda tidak memiliki akses untuk impor data.');
    }

    public function index()
    {
        return view('app.pages.import', [
            'lastReport' => session('import_report'),
            'lastErrors' => session('import_errors', []),
        ]);
    }

    public function template(string $type)
    {
        abort_unless(in_array($type, ['products', 'customers'], true), 404);
        $headers = $type === 'products'
            ? ['name', 'sku', 'barcode', 'cost_price', 'selling_price', 'current_stock', 'min_stock']
            : ['name', 'phone', 'email', 'address'];
        $sample = $type === 'products'
            ? ['Contoh Produk', 'SKU-001', '8991234567890', '5000', '7500', '20', '5']
            : ['Budi Santoso', '08123456789', 'budi@contoh.id', 'Jl. Merdeka No. 1'];
        $csv = implode(',', $headers)."\n".implode(',', $sample)."\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-import-'.$type.'.csv"',
        ]);
    }

    public function importProducts(Request $request)
    {
        $this->need('create-inventori');
        $rows = $this->readCsv($request);

        $aliases = [
            'name' => ['name', 'nama', 'nama_produk', 'produk'],
            'sku' => ['sku', 'kode', 'kode_produk'],
            'barcode' => ['barcode', 'kode_barcode', 'ean'],
            'cost_price' => ['cost_price', 'harga_beli', 'harga_pokok', 'cost'],
            'selling_price' => ['selling_price', 'harga_jual', 'harga', 'price'],
            'current_stock' => ['current_stock', 'stok', 'stock', 'qty', 'jumlah'],
            'min_stock' => ['min_stock', 'stok_minimum', 'min_stok', 'reorder'],
        ];

        $imported = 0;
        $skipped = 0;
        $errors = [];
        $seenSku = [];
        $seenBarcode = [];

        DB::transaction(function () use ($rows, $aliases, &$imported, &$skipped, &$errors, &$seenSku, &$seenBarcode) {
            foreach ($rows as $index => $raw) {
                $line = $index + 2; // baris 1 = header
                $row = $this->mapRow($raw, $aliases);
                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '') {
                    $errors[] = "Baris {$line}: nama produk wajib diisi.";
                    $skipped++;
                    continue;
                }
                $sku = trim((string) ($row['sku'] ?? ''));
                $barcode = trim((string) ($row['barcode'] ?? ''));
                $selling = $this->toNumber($row['selling_price'] ?? 0);
                if ($selling === null || $selling < 0) {
                    $errors[] = "Baris {$line}: harga jual tidak valid.";
                    $skipped++;
                    continue;
                }
                $cost = $this->toNumber($row['cost_price'] ?? 0);
                $stock = $this->toNumber($row['current_stock'] ?? 0);
                $minStock = $this->toNumber($row['min_stock'] ?? 0);
                if ($cost === null || $cost < 0 || $stock === null || $stock < 0 || $minStock === null || $minStock < 0) {
                    $errors[] = "Baris {$line}: angka harga/stok tidak valid.";
                    $skipped++;
                    continue;
                }
                if ($sku !== '' && (isset($seenSku[$sku]) || Product::withTrashed()->where('sku', $sku)->exists())) {
                    $errors[] = "Baris {$line}: SKU {$sku} duplikat, dilewati.";
                    $skipped++;
                    continue;
                }
                if ($barcode !== '' && (isset($seenBarcode[$barcode]) || Product::withTrashed()->where('barcode', $barcode)->exists())) {
                    $errors[] = "Baris {$line}: barcode {$barcode} duplikat, dilewati.";
                    $skipped++;
                    continue;
                }

                try {
                    Product::create([
                        'name' => $name,
                        'sku' => $sku !== '' ? $sku : null,
                        'barcode' => $barcode !== '' ? $barcode : null,
                        'cost_price' => $cost,
                        'selling_price' => $selling,
                        'current_stock' => (int) $stock,
                        'min_stock' => (int) $minStock,
                        'active' => true,
                    ]);
                    if ($sku !== '') {
                        $seenSku[$sku] = true;
                    }
                    if ($barcode !== '') {
                        $seenBarcode[$barcode] = true;
                    }
                    $imported++;
                } catch (\Throwable $e) {
                    $errors[] = "Baris {$line}: ".$e->getMessage();
                    $skipped++;
                }
            }
        });

        return redirect()->route('import.index')->with('success', "Impor produk selesai: {$imported} masuk, {$skipped} dilewati.")
            ->with('import_report', ['type' => 'Produk', 'imported' => $imported, 'skipped' => $skipped])
            ->with('import_errors', array_slice($errors, 0, 30));
    }

    public function importCustomers(Request $request)
    {
        $this->need('create-master-data');
        $rows = $this->readCsv($request);

        $aliases = [
            'name' => ['name', 'nama', 'nama_pelanggan', 'pelanggan'],
            'phone' => ['phone', 'telepon', 'telp', 'no_hp', 'hp', 'whatsapp'],
            'email' => ['email', 'e-mail', 'surel'],
            'address' => ['address', 'alamat'],
        ];

        $imported = 0;
        $skipped = 0;
        $errors = [];
        $seenEmails = [];
        $seenPhones = [];

        DB::transaction(function () use ($rows, $aliases, &$imported, &$skipped, &$errors, &$seenEmails, &$seenPhones) {
            foreach ($rows as $index => $raw) {
                $line = $index + 2;
                $row = $this->mapRow($raw, $aliases);
                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '') {
                    $errors[] = "Baris {$line}: nama pelanggan wajib diisi.";
                    $skipped++;
                    continue;
                }
                $phone = trim((string) ($row['phone'] ?? ''));
                $email = strtolower(trim((string) ($row['email'] ?? '')));
                if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Baris {$line}: email tidak valid.";
                    $skipped++;
                    continue;
                }
                if ($email !== '' && (isset($seenEmails[$email]) || Customer::withTrashed()->where('email', $email)->exists())) {
                    $errors[] = "Baris {$line}: email {$email} duplikat, dilewati.";
                    $skipped++;
                    continue;
                }
                if ($phone !== '' && (isset($seenPhones[$phone]) || Customer::where('phone', $phone)->exists())) {
                    $errors[] = "Baris {$line}: nomor telepon {$phone} duplikat, dilewati.";
                    $skipped++;
                    continue;
                }

                try {
                    Customer::create([
                        'name' => $name,
                        'phone' => $phone !== '' ? $phone : null,
                        'email' => $email !== '' ? $email : null,
                        'address' => trim((string) ($row['address'] ?? '')) ?: null,
                        'active' => true,
                    ]);
                    if ($email !== '') {
                        $seenEmails[$email] = true;
                    }
                    if ($phone !== '') {
                        $seenPhones[$phone] = true;
                    }
                    $imported++;
                } catch (\Throwable $e) {
                    $errors[] = "Baris {$line}: ".$e->getMessage();
                    $skipped++;
                }
            }
        });

        return redirect()->route('import.index')->with('success', "Impor pelanggan selesai: {$imported} masuk, {$skipped} dilewati.")
            ->with('import_report', ['type' => 'Pelanggan', 'imported' => $imported, 'skipped' => $skipped])
            ->with('import_errors', array_slice($errors, 0, 30));
    }

    /** @return array<int,array<int,string>> */
    private function readCsv(Request $request): array
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:5120',
        ], [
            'file.required' => 'File CSV wajib dipilih.',
            'file.mimes' => 'Format file harus CSV/TXT.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $path = $request->file('file')->getRealPath();
        $content = (string) file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $headers = null;
        $rows = [];
        while (($line = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($line === [null] || $line === []) {
                continue;
            }
            if ($headers === null) {
                $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $line);
                continue;
            }
            if (count(array_filter($line, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $assoc = [];
            foreach ($headers as $i => $key) {
                $assoc[$key] = $line[$i] ?? '';
            }
            $rows[] = $assoc;
            if (count($rows) >= self::MAX_ROWS) {
                break;
            }
        }
        fclose($handle);

        if ($headers === null || $headers === []) {
            throw ValidationException::withMessages(['file' => 'File CSV kosong atau header tidak terbaca.']);
        }

        return $rows;
    }

    /**
     * @param  array<string,string>  $row
     * @param  array<string,array<int,string>>  $aliases
     * @return array<string,string>
     */
    private function mapRow(array $row, array $aliases): array
    {
        $out = [];
        $lower = array_change_key_case($row, CASE_LOWER);
        foreach ($aliases as $canonical => $candidates) {
            foreach ($candidates as $key) {
                if (array_key_exists($key, $lower)) {
                    $out[$canonical] = $lower[$key];
                    break;
                }
            }
        }

        return $out;
    }

    private function toNumber(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        $value = trim((string) $value);
        if ($value === '') {
            return 0.0;
        }
        $value = preg_replace('/[^0-9,.\-]/', '', $value) ?? '';
        if ($value === '' || $value === '-' || $value === '.') {
            return null;
        }
        $hasComma = str_contains($value, ',');
        $hasDot = str_contains($value, '.');
        if ($hasComma && $hasDot) {
            if (strrpos($value, ',') > strrpos($value, '.')) {
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                $value = str_replace(',', '', $value);
            }
        } elseif ($hasComma) {
            // 15,000 atau 15,5 -> anggap desimal bila 1-2 digit di belakang koma.
            $value = preg_match('/,\d{1,2}$/', $value) ? str_replace(',', '.', $value) : str_replace(',', '', $value);
        } elseif ($hasDot && preg_match('/\.\d{3}(\.\d{3})*$/', $value)) {
            // 15.000 / 1.500.000 = pemisah ribuan gaya Indonesia.
            $value = str_replace('.', '', $value);
        }

        return is_numeric($value) ? (float) $value : null;
    }
}
