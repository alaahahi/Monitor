<?php

namespace App\Services;

use App\Models\HubError;
use App\Models\HubSystem;
use Illuminate\Support\Str;

class ErrorGrouper
{
    /**
     * Stores log entries newer than the system cursor, grouped by fingerprint.
     *
     * @param  list<array<string, mixed>>  $entries
     * @return list<HubError> groups that are new or came back after being resolved (empty on the first run)
     */
    public function ingest(HubSystem $system, array $entries): array
    {
        $cursor = $system->errors_cursor;
        $cursorAt = (string) ($cursor['at'] ?? '');
        $seen = array_flip($cursor['hashes'] ?? []);

        usort($entries, fn ($a, $b) => strcmp((string) ($a['timestamp'] ?? ''), (string) ($b['timestamp'] ?? '')));

        $newestAt = $cursorAt;
        $newestHashes = $cursor['hashes'] ?? [];
        $fresh = [];

        foreach ($entries as $entry) {
            $at = (string) ($entry['timestamp'] ?? '');
            $hash = sha1((string) ($entry['raw'] ?? $entry['message'] ?? ''));

            if ($at === '' || strcmp($at, $cursorAt) < 0 || ($at === $cursorAt && isset($seen[$hash]))) {
                continue;
            }

            if (strcmp($at, $newestAt) > 0) {
                $newestAt = $at;
                $newestHashes = [];
            }
            if ($at === $newestAt) {
                $newestHashes[] = $hash;
            }

            $group = $this->record($system, $entry, $at);
            if ($group !== null) {
                $fresh[$group->id] = $group;
            }
        }

        $system->forceFill(['errors_cursor' => [
            'at' => $newestAt,
            'hashes' => array_values(array_unique($newestHashes)),
        ]])->save();

        // The first run imports history; it must not flood the chat.
        return $cursor === null ? [] : array_values($fresh);
    }

    public function fingerprint(string $level, string $message): string
    {
        $line = strtok($message, "\r\n") ?: $message;
        $line = preg_replace('/\b[0-9a-f]{8}-[0-9a-f-]{27}\b|\b[0-9a-f]{16,}\b/i', '#', $line);
        $line = preg_replace('/\'[^\']*\'|"[^"]*"/', '?', $line);
        $line = preg_replace('/\d+/', '#', $line);

        return sha1(strtoupper($level).'|'.mb_substr($line, 0, 300));
    }

    /** Returns the group only when it needs attention. */
    protected function record(HubSystem $system, array $entry, string $at): ?HubError
    {
        $level = strtoupper((string) ($entry['level'] ?? 'ERROR'));
        $message = Redactor::clean((string) ($entry['message'] ?? ''));
        $sample = Str::limit(Redactor::clean((string) ($entry['raw'] ?? $message)), 6000);

        $group = HubError::query()->firstOrNew([
            'hub_system_id' => $system->id,
            'fingerprint' => $this->fingerprint($level, $message),
        ]);

        if (! $group->exists) {
            $group->fill([
                'level' => $level,
                'message' => Str::limit(strtok($message, "\r\n") ?: $message, 500),
                'sample' => $sample,
                'occurrences' => 1,
                'first_seen_at' => $at,
                'last_seen_at' => $at,
            ])->save();

            return $group;
        }

        $reopened = $group->resolved_at !== null;
        $group->fill([
            'sample' => $sample,
            'occurrences' => $group->occurrences + 1,
            'last_seen_at' => max($group->last_seen_at, $at),
            'resolved_at' => null,
        ])->save();

        return $reopened ? $group : null;
    }
}
