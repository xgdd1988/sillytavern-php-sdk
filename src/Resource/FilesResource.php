<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Resource;

/**
 * File and asset endpoints (/api/files, /api/assets).
 */
class FilesResource extends AbstractResource
{
    public function sanitizeFilename(string $filename): array|string|null
    {
        return $this->client->post('/api/files/sanitize-filename', ['filename' => $filename]);
    }

    /** @param array<string, mixed> $data */
    public function upload(array $data): array|string|null
    {
        return $this->client->post('/api/files/upload', $data);
    }

    /** @param array<string, mixed> $data */
    public function delete(array $data): array|string|null
    {
        return $this->client->post('/api/files/delete', $data);
    }

    /** @param array<string, mixed> $data */
    public function verify(array $data): array|string|null
    {
        return $this->client->post('/api/files/verify', $data);
    }

    /** @param array<string, mixed> $data */
    public function assetGet(array $data): array|string|null
    {
        return $this->client->post('/api/assets/get', $data);
    }

    /** @param array<string, mixed> $data */
    public function assetDownload(array $data): array|string|null
    {
        return $this->client->post('/api/assets/download', $data);
    }

    /** @param array<string, mixed> $data */
    public function assetDelete(array $data): array|string|null
    {
        return $this->client->post('/api/assets/delete', $data);
    }

    /** @param array<string, mixed> $data */
    public function assetCharacter(array $data): array|string|null
    {
        return $this->client->post('/api/assets/character', $data);
    }
}
