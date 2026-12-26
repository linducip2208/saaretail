<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PaymentProof;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Verifikasi bukti pembayaran transfer manual yang diunggah pelanggan dari
 * portal. Verifikasi membuat record Payment + memperbarui sisa/status order
 * secara server-side (nominal mengikuti bukti atau sisa tagihan).
 */
class PaymentProofController extends Controller
{
    private function need(string $perm): void
    {
        abort_unless((bool) auth()->user()?->hasPermission($perm), 403, 'Anda tidak memiliki akses untuk aksi ini.');
    }

    public function index()
    {
        $this->need('view-transaksi');
        $user = auth()->user();
        $allowedOutlets = $user?->getAccessibleOutletIds() ?? [];
        $query = PaymentProof::with(['order.customer', 'order.outlet', 'paymentMethod', 'payment'])
            ->whereHas('order', fn ($q) => $allowedOutlets === []
                ? $q->whereRaw('1 = 0')
                : $q->withoutGlobalScopes()->whereIn('outlet_id', $allowedOutlets));
        $proofs = $query->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->latest('id')->limit(200)->get();

        return view('app.pages.payment-proofs', ['proofs' => $proofs]);
    }

    public function verify(Request $request, int $proof): RedirectResponse
    {
        $this->need('edit-transaksi');
        $data = $request->validate(['review_notes' => 'nullable|string|max:500']);
        $record = PaymentProof::with('order')->findOrFail($proof);
        $order = $record->order;
        abort_unless($order, 404);
        $allowedOutlets = auth()->user()?->getAccessibleOutletIds() ?? [];
        abort_unless(in_array((int) $order->outlet_id, array_map('intval', $allowedOutlets), true), 403, 'Outlet order ini bukan kewenangan Anda.');
        if ($record->status !== 'pending') {
            return back()->withErrors(['proof' => 'Bukti pembayaran ini sudah diproses ('.$record->status.').']);
        }
        $amount = (float) $record->amount > 0 ? (float) $record->amount : (float) $order->remaining_amount;
        if ($amount <= 0) {
            return back()->withErrors(['proof' => 'Order ini tidak memiliki sisa tagihan.']);
        }
        $methodId = (int) ($record->payment_method_id ?: PaymentMethod::where('active', true)->orderBy('id')->value('id'));
        if ($methodId < 1) {
            return back()->withErrors(['proof' => 'Metode pembayaran aktif belum tersedia.']);
        }
        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_method_id' => $methodId,
            'amount' => $amount,
            'split_index' => (int) Payment::where('order_id', $order->id)->count(),
            'reference_number' => 'PROOF-'.$record->id,
            'status' => 'success',
            'paid_at' => now(),
        ]);
        $paid = (float) Payment::where('order_id', $order->id)->whereIn('status', ['success', 'confirmed', 'completed'])->sum('amount');
        $deposit = (float) ($order->deposit_amount ?? 0);
        $remaining = max(0, round((float) $order->total_amount - $paid - $deposit, 2));
        $order->update([
            'remaining_amount' => $remaining,
            'payment_status' => $remaining <= 0 ? 'paid' : (($paid + $deposit) > 0 ? 'partial' : 'pending'),
            'order_status' => ($remaining <= 0 && $order->order_status === 'pending') ? 'completed' : $order->order_status,
        ]);
        $record->update([
            'status' => 'verified',
            'payment_id' => $payment->id,
            'payment_method_id' => $methodId,
            'verified_at' => now(),
            'verified_by' => auth()->id(),
            'review_notes' => $data['review_notes'] ?? null,
        ]);

        return back()->with('success', 'Bukti pembayaran #'.$record->id.' terverifikasi. Pembayaran Rp'.number_format($amount).' dicatat.');
    }

    public function reject(Request $request, int $proof): RedirectResponse
    {
        $this->need('edit-transaksi');
        $data = $request->validate(['review_notes' => 'nullable|string|max:500']);
        $record = PaymentProof::with('order')->findOrFail($proof);
        $order = $record->order;
        abort_unless($order, 404);
        $allowedOutlets = auth()->user()?->getAccessibleOutletIds() ?? [];
        abort_unless(in_array((int) $order->outlet_id, array_map('intval', $allowedOutlets), true), 403, 'Outlet order ini bukan kewenangan Anda.');
        if ($record->status !== 'pending') {
            return back()->withErrors(['proof' => 'Bukti pembayaran ini sudah diproses ('.$record->status.').']);
        }
        $record->update([
            'status' => 'rejected',
            'verified_at' => now(),
            'verified_by' => auth()->id(),
            'review_notes' => $data['review_notes'] ?? 'Ditolak admin',
        ]);

        return back()->with('success', 'Bukti pembayaran #'.$record->id.' ditolak.');
    }
}
