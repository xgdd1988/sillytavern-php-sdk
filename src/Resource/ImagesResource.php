<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Resource;

/**
 * Image endpoints (/api/images, /api/backgrounds, /api/avatars, /api/sprites).
 */
class ImagesResource extends AbstractResource
{
    // ---- images ----

    /** @param array<string, mixed> $data expects 'image' (base64) and 'format' */
    public function upload(array $data): array|string|null
    {
        return $this->client->post('/api/images/upload', $data);
    }

    public function list(?string $folder = null): array|string|null
    {
        $path = '/api/images/list';
        if ($folder !== null && $folder !== '') {
            $path .= '/' . rawurlencode($folder);
        }

        return $this->client->post($path);
    }

    public function folders(): array|string|null
    {
        return $this->client->post('/api/images/folders');
    }

    /** @param array<string, mixed> $data */
    public function delete(array $data): array|string|null
    {
        return $this->client->post('/api/images/delete', $data);
    }

    // ---- backgrounds ----

    public function backgrounds(): array|string|null
    {
        return $this->client->post('/api/backgrounds/all');
    }

    public function backgroundFolders(): array|string|null
    {
        return $this->client->post('/api/backgrounds/folders');
    }

    /** @param array<string, mixed> $data */
    public function backgroundDelete(array $data): array|string|null
    {
        return $this->client->post('/api/backgrounds/delete', $data);
    }

    /** @param array<string, mixed> $data */
    public function backgroundRename(array $data): array|string|null
    {
        return $this->client->post('/api/backgrounds/rename', $data);
    }

    /** @param array<string, mixed> $data */
    public function backgroundUpload(array $data): array|string|null
    {
        return $this->client->post('/api/backgrounds/upload', $data);
    }

    // ---- avatars ----

    public function avatarGet(string $avatar): array|string|null
    {
        return $this->client->post('/api/avatars/get', ['avatar' => $avatar]);
    }

    public function avatarDelete(string $avatar): array|string|null
    {
        return $this->client->post('/api/avatars/delete', ['avatar' => $avatar]);
    }

    /** @param array<string, mixed> $data */
    public function avatarUpload(array $data): array|string|null
    {
        return $this->client->post('/api/avatars/upload', $data);
    }

    // ---- sprites ----

    public function spriteGet(string $name): array|string|null
    {
        return $this->client->get('/api/sprites/get?name=' . rawurlencode($name));
    }

    /** @param array<string, mixed> $data */
    public function spriteDelete(array $data): array|string|null
    {
        return $this->client->post('/api/sprites/delete', $data);
    }

    /** @param array<string, mixed> $data */
    public function spriteUpload(array $data): array|string|null
    {
        return $this->client->post('/api/sprites/upload', $data);
    }
}
