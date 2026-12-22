<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Resource;

use SillyTavern\SDK\Client;

/**
 * Chat endpoints (/api/chats).
 *
 * All chat file name fields are normalized via Client::sanitizeChatFilename()
 * so read and write paths always agree on the same safe name.
 */
class ChatsResource extends AbstractResource
{
    /** @var list<string> Payload keys that hold a chat file name. */
    private const FILENAME_KEYS = ['file_name', 'new_file_name', 'old_file_name', 'target_file_name'];

    /** @param array<string, mixed> $data */
    public function save(array $data): array|string|null
    {
        return $this->client->post('/api/chats/save', $this->sanitizePayload($data));
    }

    /** @param array<string, mixed> $data */
    public function get(array $data): array|string|null
    {
        return $this->client->post('/api/chats/get', $this->sanitizePayload($data));
    }

    /** @param array<string, mixed> $data */
    public function rename(array $data): array|string|null
    {
        return $this->client->post('/api/chats/rename', $this->sanitizePayload($data));
    }

    /** @param array<string, mixed> $data */
    public function delete(array $data): array|string|null
    {
        return $this->client->post('/api/chats/delete', $this->sanitizePayload($data));
    }

    /** @param array<string, mixed> $data */
    public function export(array $data): array|string|null
    {
        return $this->client->post('/api/chats/export', $this->sanitizePayload($data));
    }

    /** @param array<string, mixed> $data */
    public function import(array $data): array|string|null
    {
        return $this->client->post('/api/chats/import', $this->sanitizePayload($data));
    }

    /** @param array<string, mixed> $data */
    public function search(array $data): array|string|null
    {
        return $this->client->post('/api/chats/search', $this->sanitizePayload($data));
    }

    /** @param array<string, mixed> $data */
    public function recent(array $data = []): array|string|null
    {
        return $this->client->post('/api/chats/recent', $this->sanitizePayload($data));
    }

    /** @param array<string, mixed> $data */
    public function groupImport(array $data): array|string|null
    {
        return $this->client->post('/api/chats/group/import', $this->sanitizePayload($data));
    }

    /** @param array<string, mixed> $data */
    public function groupGet(array $data): array|string|null
    {
        return $this->client->post('/api/chats/group/get', $this->sanitizePayload($data));
    }

    /** @param array<string, mixed> $data */
    public function groupInfo(array $data): array|string|null
    {
        return $this->client->post('/api/chats/group/info', $this->sanitizePayload($data));
    }

    /** @param array<string, mixed> $data */
    public function groupDelete(array $data): array|string|null
    {
        return $this->client->post('/api/chats/group/delete', $this->sanitizePayload($data));
    }

    /** @param array<string, mixed> $data */
    public function groupSave(array $data): array|string|null
    {
        return $this->client->post('/api/chats/group/save', $this->sanitizePayload($data));
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function sanitizePayload(array $data): array
    {
        foreach (self::FILENAME_KEYS as $key) {
            if (isset($data[$key]) && is_string($data[$key])) {
                $data[$key] = Client::sanitizeChatFilename($data[$key]);
            }
        }

        return $data;
    }
}
