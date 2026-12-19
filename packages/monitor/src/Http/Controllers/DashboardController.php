<?php

namespace MonitorHub\Agent\Http\Controllers;

class DashboardController
{
    public function __invoke(): \Illuminate\View\View
    {
        return view('monitor-agent::dashboard', [
            'project' => config('monitor.project_name'),
            'apiBase' => url('/monitor/api'),
        ]);
    }
}
