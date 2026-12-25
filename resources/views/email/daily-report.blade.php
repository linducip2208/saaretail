<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan Harian {{ $summary['date'] ?? '' }}</title>
</head>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0">
  <tr>
    <td style="background:#1e40af;color:#ffffff;padding:20px 24px">
      <div style="font-size:12px;letter-spacing:.08em;text-transform:uppercase;opacity:.85">{{ $brand }}</div>
      <h1 style="margin:6px 0 0;font-size:20px">Laporan Harian {{ $summary['date'] ?? '' }}</h1>
      <div style="font-size:13px;opacity:.9;margin-top:4px">{{ $outletName }}</div>
    </td>
  </tr>
  <tr>
    <td style="padding:20px 24px">
      <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse">
        <tr>
          <td style="padding:10px 12px;background:#f8fafc;border:1px solid #e2e8f0;font-size:13px;color:#475569">Transaksi</td>
          <td style="padding:10px 12px;border:1px solid #e2e8f0;font-size:16px;font-weight:bold;text-align:right">{{ number_format((float) ($summary['trx'] ?? 0), 0, ',', '.') }}</td>
        </tr>
        <tr>
          <td style="padding:10px 12px;background:#f8fafc;border:1px solid #e2e8f0;font-size:13px;color:#475569">Omzet</td>
          <td style="padding:10px 12px;border:1px solid #e2e8f0;font-size:16px;font-weight:bold;text-align:right">Rp {{ number_format((float) ($summary['omzet'] ?? 0), 0, ',', '.') }}</td>
        </tr>
        <tr>
          <td style="padding:10px 12px;background:#f8fafc;border:1px solid #e2e8f0;font-size:13px;color:#475569">Diskon</td>
          <td style="padding:10px 12px;border:1px solid #e2e8f0;font-size:16px;text-align:right">Rp {{ number_format((float) ($summary['diskon'] ?? 0), 0, ',', '.') }}</td>
        </tr>
        <tr>
          <td style="padding:10px 12px;background:#f8fafc;border:1px solid #e2e8f0;font-size:13px;color:#475569">Hutang jatuh tempo</td>
          <td style="padding:10px 12px;border:1px solid #e2e8f0;font-size:16px;text-align:right">{{ number_format((float) ($summary['overduePayables'] ?? 0), 0, ',', '.') }}</td>
        </tr>
        <tr>
          <td style="padding:10px 12px;background:#f8fafc;border:1px solid #e2e8f0;font-size:13px;color:#475569">Produk stok menipis</td>
          <td style="padding:10px 12px;border:1px solid #e2e8f0;font-size:16px;text-align:right">{{ number_format((float) ($summary['lowStock'] ?? 0), 0, ',', '.') }}</td>
        </tr>
      </table>

      @if(! empty($lines))
      <div style="margin-top:18px;font-size:13px;color:#334155">
        {!! implode('<br>', array_map(fn ($l) => e($l), $lines)) !!}
      </div>
      @endif

      <p style="margin:18px 0 0;font-size:12px;color:#64748b">File XLSX komprehensif 6 sheet terlampir. Detail lengkap dapat dilihat di menu laporan aplikasi.</p>
    </td>
  </tr>
  <tr>
    <td style="padding:12px 24px;border-top:1px solid #e2e8f0;font-size:11px;color:#94a3b8">Email otomatis dari {{ $brand }}.</td>
  </tr>
</table>
</body>
</html>
