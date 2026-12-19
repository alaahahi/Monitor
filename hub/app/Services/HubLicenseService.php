<?php

namespace App\Services;

use App\Models\HubLicense;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class HubLicenseService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = HubLicense::query()->with('system')->latest('renews_at');

        if (! empty($filters['hub_system_id'])) {
            $query->where('hub_system_id', $filters['hub_system_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['q'])) {
            $q = $filters['q'];
            $query->where(function ($builder) use ($q) {
                $builder->where('customer_name', 'like', "%{$q}%")
                    ->orWhere('license_key', 'like', "%{$q}%")
                    ->orWhere('plan', 'like', "%{$q}%");
            });
        }

        if (($filters['due'] ?? null) === '1') {
            $query->whereDate('renews_at', '<=', now()->addDays(30));
        }

        $paginator = $query->paginate($perPage)->withQueryString();

        $paginator->getCollection()->each(fn (HubLicense $license) => $license->syncComputedStatus());

        return $paginator;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): HubLicense
    {
        return DB::transaction(function () use ($data) {
            $license = HubLicense::create($this->prepare($data));
            $license->syncComputedStatus();

            return $license->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(HubLicense $license, array $data): HubLicense
    {
        return DB::transaction(function () use ($license, $data) {
            $license->update($this->prepare($data, $license));
            $license->syncComputedStatus();

            return $license->refresh();
        });
    }

    public function delete(HubLicense $license): void
    {
        $license->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function prepare(array $data, ?HubLicense $existing = null): array
    {
        $payload = [
            'hub_system_id' => (int) ($data['hub_system_id'] ?? $existing?->hub_system_id),
            'customer_name' => trim((string) ($data['customer_name'] ?? $existing?->customer_name)),
            'license_key' => $data['license_key'] ?? $existing?->license_key,
            'plan' => $data['plan'] ?? $existing?->plan,
            'starts_at' => $data['starts_at'] ?? $existing?->starts_at,
            'renews_at' => $data['renews_at'] ?? $existing?->renews_at,
            'remind_days' => (int) ($data['remind_days'] ?? $existing?->remind_days ?? 30),
            'notes' => $data['notes'] ?? $existing?->notes,
        ];

        foreach (['domain', 'fingerprint', 'type'] as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = $data[$field] ?: ($field === 'type' ? 'standard' : null);
            }
        }

        $temp = new HubLicense($payload);
        $payload['status'] = $temp->computedStatus();

        return $payload;
    }
}
