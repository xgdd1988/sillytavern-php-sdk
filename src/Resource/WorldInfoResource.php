<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Resource;

/**
 * World Info endpoints (/api/worldinfo).
 */
class WorldInfoResource extends AbstractResource
{
    public function list(): array|string|null
    {
        return $this->client->post('/api/worldinfo/list');
    }

    public function get(string $name): array|string|null
    {
        return $this->client->post('/api/worldinfo/get', ['name' => $name]);
    }

    /** @param array<string, mixed> $data */
    public function edit(array $data): array|string|null
    {
        return $this->client->post('/api/worldinfo/edit', $data);
    }

    public function delete(string $name): array|string|null
    {
        return $this->client->post('/api/worldinfo/delete', ['name' => $name]);
    }

    /** @param array<string, mixed> $data */
    public function import(array $data): array|string|null
    {
        return $this->client->post('/api/worldinfo/import', $data);
    }
}
