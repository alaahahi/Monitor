<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hub\StoreHubLicenseRequest;
use App\Http\Requests\Hub\UpdateHubLicenseRequest;
use App\Models\HubLicense;
use App\Models\HubSystem;
use App\Services\HubLicenseService;
use App\Services\LicenseIssuer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class HubLicensesController extends Controller
{
    public function __construct(
        protected HubLicenseService $service
    ) {}

    public function index(Request $request): View
    {
        $licenses = $this->service->paginate([
            'hub_system_id' => $request->query('system'),
            'status' => $request->query('status'),
            'q' => $request->query('q'),
            'due' => $request->query('due'),
        ], (int) $request->query('per_page', 15));

        $stats = [
            'total' => HubLicense::count(),
            'active' => HubLicense::where('status', 'active')->count(),
            'expiring' => HubLicense::where('status', 'expiring')->count(),
            'expired' => HubLicense::where('status', 'expired')->count(),
        ];

        return view('hub.licenses.index', [
            'licenses' => $licenses,
            'systems' => HubSystem::orderBy('name')->get(['id', 'name', 'project_key']),
            'stats' => $stats,
            'filters' => $request->only(['system', 'status', 'q', 'due', 'per_page']),
        ]);
    }

    public function create(Request $request): View
    {
        return view('hub.licenses.form', [
            'license' => new HubLicense([
                'hub_system_id' => $request->query('system'),
                'remind_days' => 30,
                'starts_at' => now()->toDateString(),
                'renews_at' => now()->addYear()->toDateString(),
            ]),
            'systems' => HubSystem::orderBy('name')->get(['id', 'name', 'project_key']),
            'mode' => 'create',
        ]);
    }

    public function store(StoreHubLicenseRequest $request): RedirectResponse
    {
        $license = $this->service->create($request->validated());

        return redirect()
            ->route('hub.activations', ['tab' => 'customers'])
            ->with('success', 'تمت إضافة ترخيص: '.$license->customer_name);
    }

    public function edit(HubLicense $license): View
    {
        return view('hub.licenses.form', [
            'license' => $license,
            'systems' => HubSystem::orderBy('name')->get(['id', 'name', 'project_key']),
            'mode' => 'edit',
        ]);
    }

    public function update(UpdateHubLicenseRequest $request, HubLicense $license): RedirectResponse
    {
        $this->service->update($license, $request->validated());

        return redirect()
            ->route('hub.activations', ['tab' => 'customers'])
            ->with('success', 'تم تحديث الترخيص');
    }

    public function issue(HubLicense $license, LicenseIssuer $issuer): RedirectResponse
    {
        try {
            $issuer->issue($license);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'صدر مفتاح الترخيص');
    }

    public function renew(Request $request, HubLicense $license, LicenseIssuer $issuer): RedirectResponse
    {
        $months = (int) $request->validate(['months' => ['required', 'integer', 'in:1,3,6,12']])['months'];

        // Fail before moving the date, not after.
        if (! $issuer->hasKeys()) {
            return back()->with('error', 'لا يوجد مفتاح توقيع. شغّل: php artisan hub:license-keys');
        }

        try {
            $issuer->renew($license, $months);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $delivery = $issuer->deliver($license);
        $message = 'تم التجديد حتى '.$license->renews_at->toDateString();

        return $delivery['ok']
            ? back()->with('success', $message.' وتفعّل على النظام')
            : back()->with('success', $message)->with('error', 'لم يُرسل للنظام: '.$delivery['message']);
    }

    public function deliver(HubLicense $license, LicenseIssuer $issuer): RedirectResponse
    {
        $result = $issuer->deliver($license);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function destroy(HubLicense $license): RedirectResponse
    {
        $this->service->delete($license);

        return redirect()
            ->route('hub.activations', ['tab' => 'customers'])
            ->with('success', 'تم حذف الترخيص');
    }
}
