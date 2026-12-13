<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Resource;

/**
 * Preset endpoints (/api/presets).
 */
class PresetsResource extends AbstractResource
{
    /** @param array<string, mixed> $data */
    public function save(array $data): array|string|null
    {
        return $this->client->post('/api/presets/save', $data);
    }

    /** @param array<string, mixed> $data */
    public function delete(array $data): array|string|null
    {
        return $this->client->post('/api/presets/delete', $data);
    }

    /** @param array<string, mixed> $data */
    public function restore(array $data): array|string|null
    {
        return $this->client->post('/api/presets/restore', $data);
    }
}
