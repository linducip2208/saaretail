<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasNotification;
use App\Models\Saas\SaasNotificationTemplate;
use App\Services\Saas\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index()
    {
        $query = SaasNotification::query()->latest('id');
        if ($status = request('status')) {
            $query->where('status', $status);
        }
        if ($event = request('event')) {
            $query->where('event', $event);
        }

        return view('saas.notifications', [
            'notifications' => $query->paginate(40)->withQueryString(),
            'events' => SaasNotification::distinct()->orderBy('event')->pluck('event'),
            'templates' => SaasNotificationTemplate::orderBy('event')->orderBy('channel')->get(),
        ]);
    }

    public function retryFailed(NotificationService $notifications)
    {
        $stats = $notifications->retryFailed();
        $this->audit('notification.retry', "Retry notifikasi: {$stats['retried']} dicoba, {$stats['sent']} terkirim, {$stats['failed']} gagal.");

        return back()->with('success', "Retry selesai: {$stats['retried']} dicoba, {$stats['sent']} terkirim, {$stats['failed']} gagal.");
    }

    public function storeTemplate(Request $request)
    {
        $data = $request->validate([
            'event' => 'required|string|max:80',
            'channel' => 'required|in:in_app,email,webhook,whatsapp,push',
            'subject' => 'nullable|string|max:190',
            'body' => 'required|string|max:5000',
        ]);
        SaasNotificationTemplate::updateOrCreate(
            ['event' => $data['event'], 'channel' => $data['channel']],
            ['subject' => $data['subject'] ?? null, 'body' => $data['body'], 'active' => true]
        );
        $this->audit('notification.template', 'Template '.$data['event'].'/'.$data['channel'].' disimpan.');

        return back()->with('success', 'Template notifikasi disimpan.');
    }

    public function updateTemplate(Request $request, SaasNotificationTemplate $template)
    {
        $data = $request->validate([
            'subject' => 'nullable|string|max:190',
            'body' => 'required|string|max:5000',
            'active' => 'nullable|boolean',
        ]);
        $template->update([
            'subject' => $data['subject'] ?? null,
            'body' => $data['body'],
            'active' => $request->boolean('active'),
        ]);

        return back()->with('success', 'Template diperbarui.');
    }

    public function destroyTemplate(SaasNotificationTemplate $template)
    {
        $template->delete();

        return back()->with('success', 'Template dihapus.');
    }

    private function audit(string $action, string $detail): void
    {
        SaasAuditLog::create([
            'saas_user_id' => Auth::guard('saas')->id(),
            'action' => $action,
            'detail' => $detail,
            'ip' => request()->ip(),
        ]);
    }
}
