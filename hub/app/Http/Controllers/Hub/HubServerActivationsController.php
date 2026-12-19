<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Models\HubSystem;
use App\Services\ServerActivation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class HubServerActivationsController extends Controller
{
    public function __construct(protected ServerActivation $activation) {}

    public function index(): View
    {
        // Ending soonest first; sites without a date last.
        $systems = HubSystem::query()->orderByRaw('activated_until IS NULL')
            ->orderBy('activated_until')->orderBy('name')->get();

        return view('hub.servers.index', ['systems' => $systems, 'cycles' => ServerActivation::CYCLES]);
    }

    public function update(Request $request, HubSystem $system): RedirectResponse
    {
        $data = $request->validate([
            'activation_cycle' => ['required', Rule::in(array_keys(ServerActivation::CYCLES))],
            'activated_until' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $this->activation->set($system, $data['activation_cycle'], $data['activated_until'] ?? null);

        return $this->send($system, 'تم الحفظ');
    }

    public function renew(HubSystem $system): RedirectResponse
    {
        try {
            $this->activation->renew($system);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $this->send($system, 'تم التجديد حتى '.$system->activated_until->toDateString());
    }

    public function close(Request $request, HubSystem $system): RedirectResponse
    {
        $closed = (bool) $request->validate(['closed' => ['required', 'boolean']])['closed'];
        $this->activation->close($system, $closed);

        return $this->send($system, $closed ? 'طلب إغلاق الموقع حُفظ' : 'طلب فتح الموقع حُفظ');
    }

    public function push(HubSystem $system): RedirectResponse
    {
        return $this->send($system, 'أعيد الإرسال');
    }

    protected function send(HubSystem $system, string $done): RedirectResponse
    {
        return $this->activation->deliver($system)
            ? back()->with('success', $done.' ووصل للموقع '.$system->name)
            : back()->with('success', $done)->with('error', 'لم يصل للموقع: '.$system->activation_error);
    }
}
