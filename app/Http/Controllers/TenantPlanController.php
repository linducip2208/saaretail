<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\Saas\GlobalUser;
use App\Models\Saas\Product;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantMembership;
use App\Services\Saas\CentralAuthService;
use App\Services\Saas\TenantPlanService;
use App\Support\Saas\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Halaman tenant: paket per aplikasi + per cabang (self-service langganan).
 */
class TenantPlanController extends Controller
{
    public function __construct(private TenantPlanService $plans) {}

    private function tenant(): ?Tenant
    {
        return TenantContext::get() ?? request()->attributes->get('tenant');
    }

    private function membershipRole(Tenant $tenant): ?string
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }
        $global = GlobalUser::where('email', strtolower((string) $user->email))->first();
        if ($global) {
            $role = TenantMembership::where('tenant_id', $tenant->getKey())
                ->where('global_user_id', $global->getKey())->where('active', true)->value('role');
            if ($role) {
                return strtolower((string) $role);
            }
        }

        return strtolower((string) $user->role);
    }

    private function isManager(Tenant $tenant): bool
    {
        return in_array($this->membershipRole($tenant), ['owner', 'admin', 'manager'], true);
    }

    private function guardTenant(): Tenant|RedirectResponse
    {
        $tenant = $this->tenant();
        if (! $tenant) {
            return redirect('/app/workspace')->withErrors(['tenant' => 'Konteks tenant diperlukan.']);
        }

        return $tenant;
    }

    public function index(Request $request)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof RedirectResponse) {
            return $tenant;
        }
        $this->plans->ensureDefaults();
        $catalog = $this->plans->catalog();
        $productNames = Product::whereIn('slug', $catalog->pluck('product_slug')->unique()->all())
            ->pluck('name', 'slug')->all();
        $outlets = $this->plans->outletsForTenant($tenant);
        $outletsByProduct = [];
        foreach ($catalog->pluck('product_slug')->unique() as $slug) {
            $mapped = $this->plans->outletsForTenant($tenant, $slug);
            $outletsByProduct[$slug] = $mapped !== [] ? $mapped : $outlets;
        }

        $quote = null;
        if ($request->filled('product_slug') && $request->filled('plan_slug')) {
            try {
                $outletIds = $request->query('outlet_ids');
                $outletIds = is_array($outletIds) ? $outletIds : null;
                $quote = $this->plans->quote(
                    $tenant, (string) $request->query('product_slug'), (string) $request->query('plan_slug'),
                    (string) $request->query('billing_cycle', 'monthly'), $outletIds
                );
            } catch (ValidationException $e) {
                session()->flash('error', $e->getMessage());
            }
        }

        return view('app.pages.workspace-plans', [
            'tenant' => $tenant,
            'subscriptions' => $this->plans->usageSummary($tenant),
            'catalog' => $catalog->groupBy('product_slug'),
            'productNames' => $productNames,
            'outlets' => $outlets,
            'outletsByProduct' => $outletsByProduct,
            'quote' => $quote,
            'isManager' => $this->isManager($tenant),
            'webProducts' => $catalog->pluck('product_slug')->unique()->values(),
        ]);
    }

    public function subscribe(Request $request)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin/manager yang dapat berlangganan aplikasi.');
        $data = $request->validate([
            'product_slug' => 'required|string|max:60',
            'plan_slug' => 'required|string|max:60',
            'billing_cycle' => 'required|in:monthly,quarterly,yearly',
            'outlet_ids' => 'nullable|array',
            'outlet_ids.*' => 'integer|min:1',
        ]);
        $result = $this->plans->subscribe(
            $tenant, $data['product_slug'], $data['plan_slug'], $data['billing_cycle'],
            $data['outlet_ids'] ?? null, auth()->id()
        );
        $sub = $result['subscription'];
        $msg = 'Langganan aplikasi '.$sub->product_slug.' plan '.$sub->plan?->name.' aktif (status '.$sub->status.').';
        if ($result['invoice']) {
            $msg .= ' Invoice '.$result['invoice']->number.' Rp'.number_format($result['invoice']->amount).' dibuat.';
        }
        app(CentralAuthService::class)->audit(
            auth()->id(), 'product_plan.subscribed_web',
            'Langganan '.$sub->product_slug.'/'.$sub->plan?->slug.' via workspace.', $request->ip(), $tenant->getKey()
        );

        return back()->with('success', $msg);
    }

    public function changePlan(Request $request, string $product)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin/manager yang dapat mengganti plan aplikasi.');
        $data = $request->validate([
            'plan_slug' => 'required|string|max:60',
            'billing_cycle' => 'required|in:monthly,quarterly,yearly',
            'outlet_ids' => 'nullable|array',
            'outlet_ids.*' => 'integer|min:1',
        ]);
        $result = $this->plans->changePlan(
            $tenant, $product, $data['plan_slug'], $data['billing_cycle'],
            $data['outlet_ids'] ?? null, auth()->id()
        );
        $sub = $result['subscription'];
        $msg = 'Plan aplikasi '.$product.' dipindah ke '.$sub->plan?->name.'.';
        if ($result['invoice']) {
            $msg .= ' Invoice '.$result['invoice']->number.' dibuat.';
        }
        if ($result['credit_note']) {
            $msg .= ' Credit note '.$result['credit_note']->number.' diterbitkan.';
        }
        app(CentralAuthService::class)->audit(
            auth()->id(), 'product_plan.changed_web',
            'Ganti plan '.$product.' ke '.$sub->plan?->slug.' via workspace.', $request->ip(), $tenant->getKey()
        );

        return back()->with('success', $msg);
    }

    public function addBranch(Request $request, string $product)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin/manager yang dapat menambah cabang aplikasi.');
        $data = $request->validate(['outlet_id' => 'required|integer|min:1']);
        $result = $this->plans->addBranch($tenant, $product, (int) $data['outlet_id'], auth()->id());
        $msg = $result['created']
            ? 'Cabang ditambahkan ke aplikasi '.$product.(! $result['seat']->is_included ? ' (berbayar Rp'.number_format($result['seat']->unit_price).').' : ' (termasuk plan).')
            : 'Cabang sudah terdaftar pada aplikasi '.$product.'.';
        if ($result['invoice']) {
            $msg .= ' Invoice '.$result['invoice']->number.' dibuat.';
        }
        app(CentralAuthService::class)->audit(
            auth()->id(), 'product_branch.added_web',
            'Tambah cabang #'.$data['outlet_id'].' ke '.$product.' via workspace.', $request->ip(), $tenant->getKey()
        );

        return back()->with('success', $msg);
    }

    public function removeBranch(Request $request, string $product, int $outlet)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin/manager yang dapat melepas cabang aplikasi.');
        $this->plans->removeBranch($tenant, $product, $outlet, auth()->id());
        app(CentralAuthService::class)->audit(
            auth()->id(), 'product_branch.removed_web',
            'Lepas cabang #'.$outlet.' dari '.$product.' via workspace.', $request->ip(), $tenant->getKey()
        );

        return back()->with('success', 'Cabang dilepas dari langganan aplikasi '.$product.'.');
    }

    public function cancel(Request $request, string $product)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin/manager yang dapat membatalkan langganan aplikasi.');
        $this->plans->cancel($tenant, $product, auth()->id());
        app(CentralAuthService::class)->audit(
            auth()->id(), 'product_plan.cancelled_web',
            'Batalkan langganan aplikasi '.$product.' via workspace.', $request->ip(), $tenant->getKey()
        );

        return back()->with('success', 'Langganan aplikasi '.$product.' dibatalkan.');
    }

    public function scheduleChange(Request $request, string $product)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin/manager yang dapat menjadwalkan ganti plan aplikasi.');
        $data = $request->validate([
            'plan_slug' => 'required|string|max:60',
            'billing_cycle' => 'required|in:monthly,quarterly,yearly',
            'effective_at' => 'required|date|after:now',
        ]);
        $sub = $this->plans->scheduledChange(
            $tenant, $product, $data['plan_slug'], $data['billing_cycle'],
            \Illuminate\Support\Carbon::parse($data['effective_at']), auth()->id()
        );
        app(CentralAuthService::class)->audit(
            auth()->id(), 'product_plan.scheduled_web',
            'Jadwal ganti plan '.$product.' ke #'.$sub->scheduled_plan_id.' pada '.$sub->scheduled_at.'.',
            $request->ip(), $tenant->getKey()
        );

        return back()->with('success', 'Perubahan plan aplikasi dijadwalkan pada '.$sub->scheduled_at.'.');
    }

    public function cancelSchedule(Request $request, string $product)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin/manager yang dapat membatalkan jadwal ganti plan.');
        $this->plans->cancelScheduledChange($tenant, $product, auth()->id());
        app(CentralAuthService::class)->audit(
            auth()->id(), 'product_plan.schedule_cancelled_web',
            'Jadwal ganti plan '.$product.' dibatalkan via workspace.', $request->ip(), $tenant->getKey()
        );

        return back()->with('success', 'Jadwal ganti plan aplikasi '.$product.' dibatalkan.');
    }

    public function sync(Request $request, string $product)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin/manager yang dapat sinkron cabang.');
        $summary = $this->plans->syncOutletSeats($tenant, $product, auth()->id());
        $msg = 'Sinkron cabang: +'.$summary['added'].' / -'.$summary['removed'].'.';
        if ($summary['unseated'] !== []) {
            $msg .= ' Cabang belum seat: '.implode(', ', $summary['unseated']).'.';
        }

        return back()->with('success', $msg);
    }
}
