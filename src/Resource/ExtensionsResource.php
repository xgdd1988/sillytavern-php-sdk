<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Resource;

/**
 * Extension, theme, UI and quick-reply endpoints.
 */
class ExtensionsResource extends AbstractResource
{
    /** @param array<string, mixed> $data */
    public function install(array $data): array|string|null
    {
        return $this->client->post('/api/extensions/install', $data);
    }

    /** @param array<string, mixed> $data */
    public function update(array $data): array|string|null
    {
        return $this->client->post('/api/extensions/update', $data);
    }

    /** @param array<string, mixed> $data */
    public function branches(array $data): array|string|null
    {
        return $this->client->post('/api/extensions/branches', $data);
    }

    /** @param array<string, mixed> $data */
    public function switch(array $data): array|string|null
    {
        return $this->client->post('/api/extensions/switch', $data);
    }

    /** @param array<string, mixed> $data */
    public function move(array $data): array|string|null
    {
        return $this->client->post('/api/extensions/move', $data);
    }

    /** @param array<string, mixed> $data */
    public function version(array $data): array|string|null
    {
        return $this->client->post('/api/extensions/version', $data);
    }

    /** @param array<string, mixed> $data */
    public function delete(array $data): array|string|null
    {
        return $this->client->post('/api/extensions/delete', $data);
    }

    public function discover(): array|string|null
    {
        return $this->client->get('/api/extensions/discover');
    }

    /** @param array<string, mixed> $data */
    public function themeSave(array $data): array|string|null
    {
        return $this->client->post('/api/themes/save', $data);
    }

    /** @param array<string, mixed> $data */
    public function themeDelete(array $data): array|string|null
    {
        return $this->client->post('/api/themes/delete', $data);
    }

    /** @param array<string, mixed> $data */
    public function movingUiSave(array $data): array|string|null
    {
        return $this->client->post('/api/moving-ui/save', $data);
    }

    /** @param array<string, mixed> $data */
    public function quickReplySave(array $data): array|string|null
    {
        return $this->client->post('/api/quick-replies/save', $data);
    }

    /** @param array<string, mixed> $data */
    public function quickReplyDelete(array $data): array|string|null
    {
        return $this->client->post('/api/quick-replies/delete', $data);
    }
}
