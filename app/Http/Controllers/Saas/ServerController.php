<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\TenantDatabaseServer;
use Illuminate\Http\Request;

class ServerController extends Controller
{
    public function index()
    {
        $servers = TenantDatabaseServer::withCount('tenants')->get();
        return view('saas.servers', compact('servers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:central.tenant_database_servers,name',
            'host' => 'required|string|max:190',
            'port' => 'required|integer|min:1|max:65535',
            'capacity' => 'nullable|integer|min:1',
            'notes' => 'nullable|string|max:1000',
        ]);
        TenantDatabaseServer::create($data + ['active' => true]);
        return back()->with('success', 'Server database ditambahkan.');
    }

    public function update(Request $request, TenantDatabaseServer $server)
    {
        $data = $request->validate([
            'host' => 'required|string|max:190',
            'port' => 'required|integer|min:1|max:65535',
            'capacity' => 'nullable|integer|min:1',
            'active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
            'notes' => 'nullable|string|max:1000',
        ]);
        if (! empty($data['is_default'])) {
            TenantDatabaseServer::where('id', '!=', $server->getKey())->update(['is_default' => false]);
        }
        $server->update($data);
        return back()->with('success', 'Server diperbarui.');
    }
}
