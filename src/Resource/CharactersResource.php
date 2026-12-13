<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Resource;

/**
 * Character card endpoints (/api/characters).
 */
class CharactersResource extends AbstractResource
{
    /** @param array<string, mixed> $data */
    public function create(array $data): array|string|null
    {
        return $this->client->post('/api/characters/create', $data);
    }

    public function rename(string $avatarUrl, string $newName): array|string|null
    {
        return $this->client->post('/api/characters/rename', [
            'avatar_url' => $avatarUrl,
            'new_name' => $newName,
        ]);
    }

    /** @param array<string, mixed> $data */
    public function edit(array $data): array|string|null
    {
        return $this->client->post('/api/characters/edit', $data);
    }

    public function editAvatar(string $avatarUrl, string $image): array|string|null
    {
        return $this->client->post('/api/characters/edit-avatar', [
            'avatar_url' => $avatarUrl,
            'image' => $image,
        ]);
    }

    /** @param array<string, mixed> $data */
    public function editAttribute(array $data): array|string|null
    {
        return $this->client->post('/api/characters/edit-attribute', $data);
    }

    /** @param array<string, mixed> $data */
    public function mergeAttributes(array $data): array|string|null
    {
        return $this->client->post('/api/characters/merge-attributes', $data);
    }

    public function delete(string $avatarUrl): array|string|null
    {
        return $this->client->post('/api/characters/delete', ['avatar_url' => $avatarUrl]);
    }

    public function all(): array|string|null
    {
        return $this->client->post('/api/characters/all');
    }

    public function get(string $avatarUrl): array|string|null
    {
        return $this->client->post('/api/characters/get', ['avatar_url' => $avatarUrl]);
    }

    public function chats(string $avatarUrl): array|string|null
    {
        return $this->client->post('/api/characters/chats', ['avatar_url' => $avatarUrl]);
    }

    /** @param array<string, mixed> $data */
    public function import(array $data): array|string|null
    {
        return $this->client->post('/api/characters/import', $data);
    }

    public function duplicate(string $avatarUrl): array|string|null
    {
        return $this->client->post('/api/characters/duplicate', ['avatar_url' => $avatarUrl]);
    }

    /** @param array<string, mixed> $data */
    public function export(array $data): array|string|null
    {
        return $this->client->post('/api/characters/export', $data);
    }
}
