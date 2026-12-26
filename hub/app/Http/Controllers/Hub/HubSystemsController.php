<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hub\StoreHubSystemRequest;
use App\Http\Requests\Hub\UpdateHubSystemRequest;
use App\Models\HubSystem;
use App\Services\HubSystemService;
use App\Services\SystemProbe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HubSystemsController extends Controller
{
    public function __construct(
        protected HubSystemService $service
    ) {}

    public function index(\Illuminate\Http\Request $request): View
    {
        $perPage = min(50, max(5, (int) $request->query('per_page', 20)));

        $systems = \App\Models\HubSystem::query()
            ->orderBy('project_key')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        $groups = $systems->getCollection()->groupBy('project_key');

        return view('hub.systems.index', [
            'paginator' => $systems,
            'groups' => $groups,
            'templates' => config('systems.project_templates', []),
        ]);
    }

    public function probe(\Illuminate\Http\Request $request, SystemProbe $probe): JsonResponse
    {
        $data = $request->validate(['base_url' => ['required', 'url:http,https', 'max:255']]);

        return response()->json($probe->check($data['base_url']));
    }

    public function create(): View
    {
        return view('hub.systems.form', [
            'system' => new HubSystem([
                'enabled' => false,
                'poll_interval_sec' => config('systems.poll_interval'),
                'timeout_sec' => config('systems.http_timeout'),
                'color' => '#38bdf8',
            ]),
            'templates' => config('systems.project_templates', []),
            'mode' => 'create',
        ]);
    }

    public function store(StoreHubSystemRequest $request): RedirectResponse
    {
        $system = $this->service->create($request->validated());

        return redirect()
            ->route('hub.systems.index')
            ->with('success', 'تمت إضافة النسخة: '.$system->name);
    }

    public function edit(HubSystem $system): View
    {
        return view('hub.systems.form', [
            'system' => $system,
            'templates' => config('systems.project_templates', []),
            'mode' => 'edit',
        ]);
    }

    public function update(UpdateHubSystemRequest $request, HubSystem $system): RedirectResponse
    {
        $this->service->update($system, $request->validated());

        return redirect()
            ->route('hub.systems.index')
            ->with('success', 'تم تحديث النظام');
    }

    public function destroy(HubSystem $system): RedirectResponse
    {
        $this->service->delete($system);

        return redirect()
            ->route('hub.systems.index')
            ->with('success', 'تم حذف النظام');
    }

    public function toggle(HubSystem $system): RedirectResponse
    {
        $this->service->toggle($system);

        return back()->with('success', $system->enabled ? 'تم التفعيل' : 'تم الإيقاف');
    }
}
