<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Resource;

/**
 * Settings endpoints (/api/settings).
 */
class SettingsResource extends AbstractResource
{
    /** @param array<string, mixed> $data */
    public function save(array $data): array|string|null
    {
        return $this->client->post('/api/settings/save', $data);
    }

    public function get(): array|string|null
    {
        return $this->client->post('/api/settings/get');
    }

    public function snapshots(): array|string|null
    {
        return $this->client->post('/api/settings/get-snapshots');
    }

    /** @param array<string, mixed> $data */
    public function loadSnapshot(array $data): array|string|null
    {
        return $this->client->post('/api/settings/load-snapshot', $data);
    }

    /** @param array<string, mixed> $data */
    public function makeSnapshot(array $data = []): array|string|null
    {
        return $this->client->post('/api/settings/make-snapshot', $data);
    }

    /** @param array<string, mixed> $data */
    public function restoreSnapshot(array $data): array|string|null
    {
        return $this->client->post('/api/settings/restore-snapshot', $data);
    }
}
