<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Resource;

/**
 * Vector store endpoints (/api/vector).
 */
class VectorsResource extends AbstractResource
{
    /** @param array<string, mixed> $data */
    public function query(array $data): array|string|null
    {
        return $this->client->post('/api/vector/query', $data);
    }

    /** @param array<string, mixed> $data */
    public function queryMulti(array $data): array|string|null
    {
        return $this->client->post('/api/vector/query-multi', $data);
    }

    /** @param array<string, mixed> $data */
    public function insert(array $data): array|string|null
    {
        return $this->client->post('/api/vector/insert', $data);
    }

    public function list(): array|string|null
    {
        return $this->client->post('/api/vector/list');
    }

    /** @param array<string, mixed> $data */
    public function delete(array $data): array|string|null
    {
        return $this->client->post('/api/vector/delete', $data);
    }

    /** @param array<string, mixed> $data */
    public function purge(array $data): array|string|null
    {
        return $this->client->post('/api/vector/purge', $data);
    }

    public function purgeAll(): array|string|null
    {
        return $this->client->post('/api/vector/purge-all');
    }
}
