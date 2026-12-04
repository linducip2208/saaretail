<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Product;
use App\Models\Order;
use App\Models\PurchaseOrder;
use App\Models\SupplierPayable;
use App\Models\NotificationPreference;
use App\Notifications\OperationalAlert;
use Illuminate\Console\Command;

class SendReminderNotifications extends Command
{
    protected $signature = 'pos:send-reminders';

    protected $description = 'Send reminder notifications for low stock and pending orders';

    public function handle(): int
    {
        $notified = 0;

        $lowStockProducts = Product::where('active', true)
            ->whereColumn('current_stock', '<=', 'min_stock')
            ->where('min_stock', '>', 0)
            ->get();

        if ($lowStockProducts->isNotEmpty()) {
            $recipients = User::notifyTargets(['*', 'view-inventori'])
                ->get()
                ->filter(fn ($u) => NotificationPreference::isEnabled($u->id, 'low_stock'));
            foreach ($recipients as $user) {
                $user->notify(new OperationalAlert(
                    'Stok Rendah',
                    $lowStockProducts->count() . ' produk mencapai stok minimum: ' . $lowStockProducts->take(5)->pluck('name')->join(', ') . ($lowStockProducts->count() > 5 ? ' dan lainnya' : ''),
                    'warning',
                ));
            }
            $notified += $recipients->count();
            $this->info("Low stock alert: {$lowStockProducts->count()} products, sent to {$recipients->count()} users.");
        }

        $overdueOrders = Order::where('payment_status', 'pending')
            ->excludeCancelled()
            ->where('created_at', '<', now()->subHours(24))
            ->get();

        if ($overdueOrders->isNotEmpty()) {
            $recipients = User::notifyTargets(['*', 'view-finance'])
                ->get()
                ->filter(fn ($u) => NotificationPreference::isEnabled($u->id, 'overdue_order'));
            foreach ($recipients as $user) {
                $user->notify(new OperationalAlert(
                    'Pembayaran Tertunda',
                    $overdueOrders->count() . ' pesanan memiliki pembayaran pending > 24 jam.',
                    'danger',
                ));
            }
            $notified += $recipients->count();
            $this->info("Overdue payment alert: {$overdueOrders->count()} orders, sent to {$recipients->count()} users.");
        }

        $overduePayables = SupplierPayable::where('status', 'pending')
            ->where('due_date', '<', now())
            ->get();

        if ($overduePayables->isNotEmpty()) {
            $recipients = User::notifyTargets(['*', 'view-pembelian', 'view-finance'])
                ->get()
                ->filter(fn ($u) => NotificationPreference::isEnabled($u->id, 'overdue_payable'));
            foreach ($recipients as $user) {
                $user->notify(new OperationalAlert(
                    'Hutang Supplier Jatuh Tempo',
                    $overduePayables->count() . ' tagihan supplier telah jatuh tempo.',
                    'danger',
                ));
            }
            $notified += $recipients->count();
            $this->info("Overdue payable alert: {$overduePayables->count()} payables, sent to {$recipients->count()} users.");
        }

        $draftPO = PurchaseOrder::where('status', 'draft')
            ->where('created_at', '<', now()->subDays(3))
            ->count();

        if ($draftPO > 0) {
            $this->info("{$draftPO} purchase order draft > 3 hari — info only, no notification sent.");
        }

        $this->info("Total notifications sent: {$notified}.");

        return self::SUCCESS;
    }
}
