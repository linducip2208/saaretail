<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\KnowledgeBaseArticle;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasUser;
use App\Models\Saas\SupportTicket;
use App\Models\Saas\SupportTicketMessage;
use App\Services\Saas\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SupportController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function index()
    {
        $query = SupportTicket::with(['tenant', 'assignee'])->withCount('messages')->latest('id');
        if ($status = request('status')) {
            $query->where('status', $status);
        }
        if ($priority = request('priority')) {
            $query->where('priority', $priority);
        }

        return view('saas.support', [
            'tickets' => $query->paginate(25)->withQueryString(),
            'articles' => KnowledgeBaseArticle::orderBy('title')->get(),
            'staff' => SaasUser::where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(SupportTicket $ticket)
    {
        $ticket->load(['tenant', 'messages', 'assignee']);

        return view('saas.support-show', [
            'ticket' => $ticket,
            'staff' => SaasUser::where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate([
            'body' => 'required|string|max:10000',
            'is_internal' => 'nullable|boolean',
            'attachment' => 'nullable|file|max:5120|mimes:pdf,png,jpg,jpeg,webp,txt,zip',
        ]);
        $attrs = [
            'ticket_id' => $ticket->getKey(),
            'author_type' => 'staff',
            'author_id' => Auth::guard('saas')->id(),
            'body' => $data['body'],
            'is_internal' => $request->boolean('is_internal'),
        ];
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $name = Str::uuid().'.'.strtolower($file->getClientOriginalExtension() ?: $file->extension());
            $path = $file->storeAs('support-tickets/'.$ticket->getKey(), $name, 'local');
            $attrs['attachment_path'] = $path;
            $attrs['attachment_name'] = $file->getClientOriginalName();
        }
        SupportTicketMessage::create($attrs);
        $ticket->update([
            'last_reply_at' => now(),
            'status' => $attrs['is_internal'] ? $ticket->status : ($ticket->status === 'closed' ? 'open' : 'pending'),
        ]);
        if (! $attrs['is_internal'] && $ticket->tenant) {
            $this->notifications->dispatch('support.reply', [
                'tenant' => $ticket->tenant,
                'title' => 'Balasan tiket support #'.$ticket->getKey(),
                'body' => Str::limit($data['body'], 200),
                'payload' => ['ticket_id' => $ticket->getKey()],
            ]);
        }
        $this->audit('support.reply', 'Balasan tiket #'.$ticket->getKey().($attrs['is_internal'] ? ' (internal)' : ''), $ticket->tenant_id);

        return back()->with('success', 'Balasan ditambahkan.');
    }

    public function update(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate([
            'status' => 'required|in:open,pending,resolved,closed',
            'priority' => 'required|in:low,normal,high,urgent',
            'assigned_to_saas_user_id' => 'nullable|exists:central.saas_users,id',
        ]);
        $ticket->update([
            'status' => $data['status'],
            'priority' => $data['priority'],
            'assigned_to_saas_user_id' => $data['assigned_to_saas_user_id'] ?? null,
            'closed_at' => $data['status'] === 'closed' ? now() : null,
        ]);
        $this->audit('support.updated', 'Tiket #'.$ticket->getKey().' → '.$data['status'].' / '.$data['priority'], $ticket->tenant_id);

        return back()->with('success', 'Tiket diperbarui.');
    }

    public function downloadAttachment(SupportTicket $ticket, SupportTicketMessage $message)
    {
        abort_unless($message->ticket_id === $ticket->getKey(), 404);
        abort_unless($message->attachment_path && Storage::disk('local')->exists($message->attachment_path), 404);

        return Storage::disk('local')->download($message->attachment_path, $message->attachment_name ?: 'lampiran');
    }

    public function kbStore(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:190',
            'category' => 'nullable|string|max:80',
            'body' => 'required|string|max:20000',
            'published' => 'nullable|boolean',
        ]);
        $slug = Str::slug($data['title']);
        $base = $slug;
        $i = 1;
        while (KnowledgeBaseArticle::where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$i);
        }
        KnowledgeBaseArticle::create([
            'slug' => $slug,
            'title' => $data['title'],
            'category' => $data['category'] ?? null,
            'body' => $data['body'],
            'published' => $request->boolean('published', true),
        ]);
        $this->audit('support.kb_created', 'Artikel KB '.$slug.' dibuat.', null);

        return back()->with('success', 'Artikel knowledge base dibuat.');
    }

    public function kbUpdate(Request $request, KnowledgeBaseArticle $article)
    {
        $data = $request->validate([
            'title' => 'required|string|max:190',
            'category' => 'nullable|string|max:80',
            'body' => 'required|string|max:20000',
            'published' => 'nullable|boolean',
        ]);
        $article->update([
            'title' => $data['title'],
            'category' => $data['category'] ?? null,
            'body' => $data['body'],
            'published' => $request->boolean('published'),
        ]);

        return back()->with('success', 'Artikel diperbarui.');
    }

    public function kbDestroy(KnowledgeBaseArticle $article)
    {
        $article->delete();

        return back()->with('success', 'Artikel dihapus.');
    }

    private function audit(string $action, string $detail, ?string $tenantId): void
    {
        SaasAuditLog::create([
            'tenant_id' => $tenantId,
            'saas_user_id' => Auth::guard('saas')->id(),
            'action' => $action,
            'detail' => $detail,
            'ip' => request()->ip(),
        ]);
    }
}
