<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Resource;

/**
 * Group chat endpoints (/api/groups).
 */
class GroupsResource extends AbstractResource
{
    public function all(): array|string|null
    {
        return $this->client->post('/api/groups/all');
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): array|string|null
    {
        return $this->client->post('/api/groups/create', $data);
    }

    /** @param array<string, mixed> $data */
    public function edit(array $data): array|string|null
    {
        return $this->client->post('/api/groups/edit', $data);
    }

    /** @param array<string, mixed> $data */
    public function delete(array $data): array|string|null
    {
        return $this->client->post('/api/groups/delete', $data);
    }
}
