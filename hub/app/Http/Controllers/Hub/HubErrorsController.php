<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Models\HubError;
use App\Models\HubSystem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HubErrorsController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'open');
        $search = trim((string) $request->query('q'));

        $errors = HubError::query()
            ->with('system')
            ->when($request->query('system'), fn ($q, $id) => $q->where('hub_system_id', $id))
            ->when($status === 'open', fn ($q) => $q->whereNull('resolved_at'))
            ->when($status === 'resolved', fn ($q) => $q->whereNotNull('resolved_at'))
            ->when($search !== '', fn ($q) => $q->where('message', 'like', "%{$search}%"))
            ->orderByDesc('last_seen_at')
            ->paginate(20)
            ->withQueryString();

        return view('hub.errors.index', [
            'errorGroups' => $errors,
            'systems' => HubSystem::orderBy('name')->get(['id', 'name']),
            'status' => $status,
        ]);
    }

    public function toggle(HubError $error): RedirectResponse
    {
        $error->update(['resolved_at' => $error->resolved_at ? null : now()]);

        return back()->with('success', $error->resolved_at ? 'تم وضعه كمحلول' : 'أعيد فتحه');
    }
}
