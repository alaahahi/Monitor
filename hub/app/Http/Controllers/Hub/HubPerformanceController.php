<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Models\HubSystem;
use App\Services\Performance;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HubPerformanceController extends Controller
{
    public function __construct(protected Performance $performance) {}

    public function index(Request $request): View
    {
        $systems = HubSystem::query()->where('enabled', true)->orderBy('name')->get();
        $system = $systems->firstWhere('slug', $request->query('system'))
            // Without a choice, open a site that is answering.
            ?? $systems->first(fn (HubSystem $s) => $s->last_ok_at && ! $s->failure_streak)
            ?? $systems->first();

        $date = (string) $request->query('date');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = now()->toDateString();
        }

        return view('hub.performance.index', [
            'systems' => $systems,
            'system' => $system,
            'date' => $date,
            'report' => $system ? $this->performance->report($system->toPollArray(), $date) : null,
        ]);
    }
}
