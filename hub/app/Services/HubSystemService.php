<?php

namespace App\Services;

use App\Models\HubSystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HubSystemService
{
    public function __construct(
        protected SystemsRegistry $registry
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): HubSystem
    {
        return DB::transaction(function () use ($data) {
            $system = HubSystem::create($this->prepare($data));
            $this->registry->forgetSnapshotCache();

            return $system;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(HubSystem $system, array $data): HubSystem
    {
        return DB::transaction(function () use ($system, $data) {
            $system->update($this->prepare($data, $system));
            $this->registry->forgetSnapshotCache();

            return $system->refresh();
        });
    }

    public function delete(HubSystem $system): void
    {
        DB::transaction(function () use ($system) {
            $system->delete();
            $this->registry->forgetSnapshotCache();
        });
    }

    public function toggle(HubSystem $system): HubSystem
    {
        $system->enabled = ! $system->enabled;
        $system->save();
        $this->registry->forgetSnapshotCache();

        return $system;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function prepare(array $data, ?HubSystem $existing = null): array
    {
        $projectKey = Str::slug((string) ($data['project_key'] ?? $existing?->project_key ?? 'system'));
        $name = trim((string) ($data['name'] ?? $existing?->name ?? $projectKey));
        $baseUrl = rtrim(trim((string) ($data['base_url'] ?? '')), '/');

        $slug = $existing?->slug;
        if (! empty($data['slug'])) {
            $slug = Str::slug((string) $data['slug']);
        } elseif (! $existing) {
            $slug = $this->registry->makeSlug($projectKey, $data['instance_label'] ?? null);
        }

        $tags = $data['tags'] ?? $existing?->tags ?? [];
        if (is_string($tags)) {
            $tags = array_values(array_filter(array_map('trim', explode(',', $tags))));
        }

        return [
            'slug' => $slug,
            'project_key' => $projectKey,
            'name' => $name,
            'base_url' => $baseUrl,
            'enabled' => (bool) ($data['enabled'] ?? $existing?->enabled ?? false),
            'poll_interval_sec' => (int) ($data['poll_interval_sec'] ?? $existing?->poll_interval_sec ?? config('systems.poll_interval')),
            'timeout_sec' => (int) ($data['timeout_sec'] ?? $existing?->timeout_sec ?? config('systems.http_timeout')),
            'tags' => $tags,
            'color' => $data['color'] ?? $existing?->color ?? '#38bdf8',
            'notes' => $data['notes'] ?? $existing?->notes,
        ];
    }
}
