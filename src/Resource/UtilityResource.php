<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Resource;

/**
 * Miscellaneous utility endpoints: translation, speech, stats, backups,
 * tokenizers, data management and content manager.
 */
class UtilityResource extends AbstractResource
{
    // ---- translation ----

    /** @param array<string, mixed> $data */
    public function translate(array $data, string $engine = 'google'): array|string|null
    {
        return $this->client->post('/api/translate/' . rawurlencode($engine), $data);
    }

    // ---- speech ----

    /** @param array<string, mixed> $data */
    public function recognize(array $data): array|string|null
    {
        return $this->client->post('/api/speech/recognize', $data);
    }

    /** @param array<string, mixed> $data */
    public function synthesize(array $data): array|string|null
    {
        return $this->client->post('/api/speech/synthesize', $data);
    }

    // ---- classify / caption ----

    /** @param array<string, mixed> $data */
    public function classify(array $data): array|string|null
    {
        return $this->client->post('/api/extra/classify/', $data);
    }

    public function classifyLabels(): array|string|null
    {
        return $this->client->post('/api/extra/classify/labels');
    }

    /** @param array<string, mixed> $data */
    public function caption(array $data): array|string|null
    {
        return $this->client->post('/api/extra/caption/', $data);
    }

    // ---- stats ----

    public function stats(): array|string|null
    {
        return $this->client->post('/api/stats/get');
    }

    public function statsRecreate(): array|string|null
    {
        return $this->client->post('/api/stats/recreate');
    }

    public function statsUpdate(): array|string|null
    {
        return $this->client->post('/api/stats/update');
    }

    // ---- backups ----

    /** @param array<string, mixed> $data */
    public function chatBackupGet(array $data): array|string|null
    {
        return $this->client->post('/api/backups/chat/get', $data);
    }

    /** @param array<string, mixed> $data */
    public function chatBackupDelete(array $data): array|string|null
    {
        return $this->client->post('/api/backups/chat/delete', $data);
    }

    /** @param array<string, mixed> $data */
    public function chatBackupDownload(array $data): array|string|null
    {
        return $this->client->post('/api/backups/chat/download', $data);
    }

    // ---- data maid ----

    public function dataMaidReport(): array|string|null
    {
        return $this->client->post('/api/data-maid/report');
    }

    /** @param array<string, mixed> $data */
    public function dataMaidFinalize(array $data): array|string|null
    {
        return $this->client->post('/api/data-maid/finalize', $data);
    }

    /** @param array<string, mixed> $data */
    public function dataMaidDelete(array $data): array|string|null
    {
        return $this->client->post('/api/data-maid/delete', $data);
    }

    // ---- content manager ----

    public function importUrl(string $url): array|string|null
    {
        return $this->client->post('/api/content/importURL', ['url' => $url]);
    }

    public function importUuid(string $uuid): array|string|null
    {
        return $this->client->post('/api/content/importUUID', ['uuid' => $uuid]);
    }

    // ---- tokenizers ----

    /** Count tokens using a tokenizer model. Common: openai, llama3, claude, gemma ... */
    public function tokenCount(string $text, string $tokenizer = 'openai'): array|string|null
    {
        return $this->client->post('/api/tokenizers/' . rawurlencode($tokenizer) . '/encode', ['text' => $text]);
    }

    /** @param array<int, int> $tokens */
    public function tokenDecode(array $tokens, string $tokenizer = 'openai'): array|string|null
    {
        return $this->client->post('/api/tokenizers/' . rawurlencode($tokenizer) . '/decode', ['tokens' => $tokens]);
    }

    public function ping(): array|string|null
    {
        return $this->client->post('/api/ping');
    }

    public function version(): array|string|null
    {
        return $this->client->get('/version');
    }
}
