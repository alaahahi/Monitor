<?php

namespace App\Services;

use App\Models\HubSystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SystemsRegistry
{
    /**
     * @return list<array<string, mixed>>
     */
    public function enabledSystems(): array
    {
        return HubSystem::query()
            ->where('enabled', true)
            ->orderBy('project_key')
            ->orderBy('name')
            ->get()
            ->map(fn (HubSystem $system) => $system->toPollArray())
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allSystems(): array
    {
        return HubSystem::query()
            ->orderBy('project_key')
            ->orderBy('name')
            ->get()
            ->map(fn (HubSystem $system) => $system->toPollArray())
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $slug): ?array
    {
        $system = HubSystem::query()->where('slug', $slug)->first();

        return $system?->toPollArray();
    }

    public function findModel(string $slug): ?HubSystem
    {
        return HubSystem::query()->where('slug', $slug)->first();
    }

    public function forgetSnapshotCache(): void
    {
        Cache::forget('hub:full_snapshot');
    }

    public function makeSlug(string $projectKey, ?string $label = null): string
    {
        $base = Str::slug($projectKey);
        $suffix = $label ? '-'.Str::slug($label) : '';
        $slug = $base.$suffix;
        $original = $slug;
        $i = 2;

        while (HubSystem::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $original.'-'.$i;
            $i++;
        }

        return $slug;
    }
}
