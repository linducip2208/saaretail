<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\SaasAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Monitoring antrian (jobs & failed_jobs) untuk admin platform.
 * Membantu operator melihat job gagal dan melakukan retry/hapus tanpa SSH.
 */
class QueueController extends Controller
{
    private function connection(): string
    {
        $conn = (string) config('queue.failed.database', '');
        if ($conn === '') {
            $conn = (string) config('database.default');
        }

        return $conn;
    }

    private function hasTable(string $table): bool
    {
        try {
            return Schema::connection($this->connection())->hasTable($table);
        } catch (\Throwable) {
            return false;
        }
    }

    public function index(Request $request)
    {
        $conn = $this->connection();
        $failed = collect();
        if ($this->hasTable('failed_jobs')) {
            $failed = DB::connection($conn)->table('failed_jobs')
                ->when($request->q, fn ($q) => $q->where('uuid', 'like', '%'.$request->q.'%')
                    ->orWhere('exception', 'like', '%'.$request->q.'%'))
                ->orderByDesc('failed_at')->paginate(20)->withQueryString();
        }
        $pending = $this->hasTable('jobs') ? (int) DB::connection($conn)->table('jobs')->count() : 0;
        $queueName = (string) config('queue.connections.database.queue', 'default');

        return view('saas.queue', [
            'failed' => $failed,
            'pending' => $pending,
            'queueName' => $queueName,
            'connection' => $conn,
        ]);
    }

    public function retry(Request $request, string $id)
    {
        try {
            Artisan::call('queue:retry', ['id' => [$id]]);
        } catch (\Throwable $e) {
            return back()->withErrors(['queue' => 'Retry gagal: '.$e->getMessage()]);
        }
        SaasAuditLog::create([
            'action' => 'queue.retried',
            'detail' => 'Job gagal '.$id.' dimasukkan ulang ke antrian.',
            'ip' => $request->ip(),
        ]);

        return back()->with('success', 'Job dijadwalkan ulang.');
    }

    public function forget(Request $request, string $id)
    {
        if ($this->hasTable('failed_jobs')) {
            DB::connection($this->connection())->table('failed_jobs')->where('uuid', $id)->orWhere('id', $id)->delete();
        }
        SaasAuditLog::create([
            'action' => 'queue.forgotten',
            'detail' => 'Job gagal '.$id.' dihapus.',
            'ip' => $request->ip(),
        ]);

        return back()->with('success', 'Job gagal dihapus.');
    }
}
