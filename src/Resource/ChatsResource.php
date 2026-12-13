<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Resource;

/**
 * Chat endpoints (/api/chats).
 */
class ChatsResource extends AbstractResource
{
    /** @param array<string, mixed> $data */
    public function save(array $data): array|string|null
    {
        return $this->client->post('/api/chats/save', $data);
    }

    /** @param array<string, mixed> $data */
    public function get(array $data): array|string|null
    {
        return $this->client->post('/api/chats/get', $data);
    }

    /** @param array<string, mixed> $data */
    public function rename(array $data): array|string|null
    {
        return $this->client->post('/api/chats/rename', $data);
    }

    /** @param array<string, mixed> $data */
    public function delete(array $data): array|string|null
    {
        return $this->client->post('/api/chats/delete', $data);
    }

    /** @param array<string, mixed> $data */
    public function export(array $data): array|string|null
    {
        return $this->client->post('/api/chats/export', $data);
    }

    /** @param array<string, mixed> $data */
    public function import(array $data): array|string|null
    {
        return $this->client->post('/api/chats/import', $data);
    }

    /** @param array<string, mixed> $data */
    public function search(array $data): array|string|null
    {
        return $this->client->post('/api/chats/search', $data);
    }

    /** @param array<string, mixed> $data */
    public function recent(array $data = []): array|string|null
    {
        return $this->client->post('/api/chats/recent', $data);
    }

    /** @param array<string, mixed> $data */
    public function groupImport(array $data): array|string|null
    {
        return $this->client->post('/api/chats/group/import', $data);
    }

    /** @param array<string, mixed> $data */
    public function groupGet(array $data): array|string|null
    {
        return $this->client->post('/api/chats/group/get', $data);
    }

    /** @param array<string, mixed> $data */
    public function groupInfo(array $data): array|string|null
    {
        return $this->client->post('/api/chats/group/info', $data);
    }

    /** @param array<string, mixed> $data */
    public function groupDelete(array $data): array|string|null
    {
        return $this->client->post('/api/chats/group/delete', $data);
    }

    /** @param array<string, mixed> $data */
    public function groupSave(array $data): array|string|null
    {
        return $this->client->post('/api/chats/group/save', $data);
    }
}
