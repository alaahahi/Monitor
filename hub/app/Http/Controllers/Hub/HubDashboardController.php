<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Services\MonitorPoller;
use App\Services\SystemsRegistry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HubDashboardController extends Controller
{
    public function __construct(
        protected MonitorPoller $poller,
        protected SystemsRegistry $registry
    ) {}

    public function index(Request $request): View
    {
        $snapshot = $this->poller->snapshot(
            force: $request->boolean('refresh')
        );

        return view('hub.dashboard', [
            'snapshot' => $snapshot,
        ]);
    }

    public function show(string $slug): View
    {
        $system = $this->registry->find($slug);

        abort_if($system === null, 404);

        $result = $this->poller->pollSystem($system);

        return view('hub.system', [
            'system' => $system,
            'result' => $result,
        ]);
    }
}
