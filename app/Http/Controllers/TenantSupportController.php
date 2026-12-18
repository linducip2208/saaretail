<?php

namespace App\Http\Controllers;

use App\Models\Saas\GlobalUser;
use App\Models\Saas\KnowledgeBaseArticle;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SupportTicket;
use App\Models\Saas\SupportTicketMessage;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantMembership;
use App\Support\Saas\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Support Center sisi tenant: buat tiket, balas, lampiran, knowledge base.
 */
class TenantSupportController extends Controller
{
    private function tenant(): ?Tenant
    {
        return TenantContext::get() ?? request()->attributes->get('tenant');
    }

    private function guardTenant(): Tenant|\Illuminate\Http\RedirectResponse
    {
        $tenant = $this->tenant();
        if (! $tenant) {
            $hasTenants = false;
            try {
                $hasTenants = Tenant::query()->exists();
            } catch (\Throwable) {
                $hasTenants = false;
            }
            if ($hasTenants) {
                return redirect('/pilih-toko')->withErrors(['tenant' => 'Pilih toko terlebih dahulu.']);
            }
            return redirect('/app')->withErrors(['tenant' => 'Konteks tenant diperlukan.']);
        }

        return $tenant;
    }

    public function index()
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }

        return view('app.pages.workspace-support', [
            'tenant' => $tenant,
            'tickets' => SupportTicket::where('tenant_id', $tenant->getKey())->latest('id')->paginate(20),
            'articles' => KnowledgeBaseArticle::where('published', true)->orderBy('category')->orderBy('title')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        $data = $request->validate([
            'subject' => 'required|string|max:190',
            'category' => 'nullable|string|max:60',
            'priority' => 'required|in:low,normal,high,urgent',
            'body' => 'required|string|max:10000',
        ]);
        $ticket = SupportTicket::create([
            'tenant_id' => $tenant->getKey(),
            'subject' => $data['subject'],
            'category' => $data['category'] ?? null,
            'priority' => $data['priority'],
            'status' => 'open',
            'opened_by_type' => 'tenant',
            'opened_by_id' => $this->authorId(),
            'last_reply_at' => now(),
        ]);
        SupportTicketMessage::create([
            'ticket_id' => $ticket->getKey(),
            'author_type' => 'tenant',
            'author_id' => $this->authorId(),
            'body' => $data['body'],
        ]);
        $this->audit($tenant, 'support.ticket_created', 'Tiket #'.$ticket->getKey().' dibuat.');

        return redirect()->route('workspace.support.show', $ticket->getKey())->with('success', 'Tiket support dibuat.');
    }

    public function show(SupportTicket $ticket)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($ticket->tenant_id === $tenant->getKey(), 404);
        $ticket->load(['messages' => fn ($q) => $q->where('is_internal', false)]);

        return view('app.pages.workspace-support-show', ['tenant' => $tenant, 'ticket' => $ticket]);
    }

    public function reply(Request $request, SupportTicket $ticket)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($ticket->tenant_id === $tenant->getKey(), 404);
        $data = $request->validate([
            'body' => 'required|string|max:10000',
            'attachment' => 'nullable|file|max:5120|mimes:pdf,png,jpg,jpeg,webp,txt,zip',
        ]);
        $attrs = [
            'ticket_id' => $ticket->getKey(),
            'author_type' => 'tenant',
            'author_id' => $this->authorId(),
            'body' => $data['body'],
            'is_internal' => false,
        ];
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $name = Str::uuid().'.'.strtolower($file->getClientOriginalExtension() ?: $file->extension());
            $path = $file->storeAs('support-tickets/'.$ticket->getKey(), $name, 'local');
            $attrs['attachment_path'] = $path;
            $attrs['attachment_name'] = $file->getClientOriginalName();
        }
        SupportTicketMessage::create($attrs);
        $ticket->update(['status' => in_array($ticket->status, ['closed', 'resolved'], true) ? 'open' : $ticket->status, 'last_reply_at' => now()]);

        return back()->with('success', 'Balasan terkirim.');
    }

    public function close(SupportTicket $ticket)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($ticket->tenant_id === $tenant->getKey(), 404);
        $ticket->update(['status' => 'closed', 'closed_at' => now()]);

        return back()->with('success', 'Tiket ditutup.');
    }

    public function downloadAttachment(SupportTicket $ticket, SupportTicketMessage $message)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($ticket->tenant_id === $tenant->getKey(), 404);
        abort_unless($message->ticket_id === $ticket->getKey() && ! $message->is_internal, 404);
        abort_unless($message->attachment_path && Storage::disk('local')->exists($message->attachment_path), 404);

        return Storage::disk('local')->download($message->attachment_path, $message->attachment_name ?: 'lampiran');
    }

    public function article(KnowledgeBaseArticle $article)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($article->published, 404);

        return view('app.pages.workspace-kb-show', ['tenant' => $tenant, 'article' => $article]);
    }

    private function authorId(): ?int
    {
        $user = Auth::user();
        if (! $user) {
            return null;
        }
        try {
            return GlobalUser::where('email', strtolower((string) $user->email))->value('id') ?? $user->getKey();
        } catch (\Throwable) {
            return $user->getKey();
        }
    }

    private function audit(Tenant $tenant, string $action, string $detail): void
    {
        SaasAuditLog::create([
            'tenant_id' => $tenant->getKey(),
            'global_user_id' => $this->authorId(),
            'action' => $action,
            'detail' => $detail,
            'ip' => request()->ip(),
        ]);
    }
}
