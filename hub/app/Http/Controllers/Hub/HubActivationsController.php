<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Models\HubLicense;
use App\Models\HubSystem;
use App\Services\HubLicenseService;
use App\Services\LicenseActivationPoller;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class HubActivationsController extends Controller
{
    public function __construct(
        protected LicenseActivationPoller $poller,
        protected HubLicenseService $licenseService
    ) {}

    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'activations');
        $snapshot = $this->poller->snapshot(force: $request->boolean('refresh'));

        $rows = $snapshot['systems'] ?? [];
        if ($project = $request->query('project')) {
            $rows = array_values(array_filter($rows, fn ($r) => ($r['project_key'] ?? null) === $project));
        }
        if ($state = $request->query('state')) {
            $rows = array_values(array_filter($rows, fn ($r) => ($r['state'] ?? null) === $state));
        }

        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(50, max(5, (int) $request->query('per_page', 15)));
        $total = count($rows);
        $slice = array_slice($rows, ($page - 1) * $perPage, $perPage);
        $activations = new LengthAwarePaginator($slice, $total, $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        $customerLicenses = null;
        $customerStats = null;
        if ($tab === 'customers') {
            $customerLicenses = $this->licenseService->paginate([
                'hub_system_id' => $request->query('system'),
                'status' => $request->query('status'),
                'q' => $request->query('q'),
                'due' => $request->query('due'),
            ], $perPage);
            $customerStats = [
                'total' => HubLicense::count(),
                'active' => HubLicense::where('status', 'active')->count(),
                'expiring' => HubLicense::where('status', 'expiring')->count(),
                'expired' => HubLicense::where('status', 'expired')->count(),
            ];
        }

        return view('hub.activations.index', [
            'tab' => $tab,
            'snapshot' => $snapshot,
            'activations' => $activations,
            'projects' => collect($snapshot['systems'] ?? [])->pluck('project_key')->unique()->filter()->values(),
            'filters' => $request->only(['project', 'state', 'per_page', 'system', 'status', 'q', 'due']),
            'customerLicenses' => $customerLicenses,
            'customerStats' => $customerStats,
            'systems' => HubSystem::orderBy('name')->get(['id', 'name', 'project_key']),
        ]);
    }
}
