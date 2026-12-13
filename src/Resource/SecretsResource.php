<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Resource;

/**
 * Secret (API keys) endpoints (/api/secrets).
 */
class SecretsResource extends AbstractResource
{
    /** @param array<string, mixed> $data */
    public function write(array $data): array|string|null
    {
        return $this->client->post('/api/secrets/write', $data);
    }

    /** @param array<string, mixed> $data */
    public function read(array $data): array|string|null
    {
        return $this->client->post('/api/secrets/read', $data);
    }

    /** @param array<string, mixed> $data */
    public function view(array $data): array|string|null
    {
        return $this->client->post('/api/secrets/view', $data);
    }

    /** @param array<string, mixed> $data */
    public function find(array $data): array|string|null
    {
        return $this->client->post('/api/secrets/find', $data);
    }

    /** @param array<string, mixed> $data */
    public function delete(array $data): array|string|null
    {
        return $this->client->post('/api/secrets/delete', $data);
    }

    /** @param array<string, mixed> $data */
    public function rotate(array $data): array|string|null
    {
        return $this->client->post('/api/secrets/rotate', $data);
    }

    /** @param array<string, mixed> $data */
    public function rename(array $data): array|string|null
    {
        return $this->client->post('/api/secrets/rename', $data);
    }

    public function settings(): array|string|null
    {
        return $this->client->post('/api/secrets/settings');
    }
}
