<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Resource;

/**
 * Web search and content extraction endpoints (/api/search).
 */
class SearchResource extends AbstractResource
{
    /** @param array<string, mixed> $data */
    public function serpApi(array $data): array|string|null
    {
        return $this->client->post('/api/search/serpapi', $data);
    }

    /** @param array<string, mixed> $data */
    public function searxng(array $data): array|string|null
    {
        return $this->client->post('/api/search/searxng', $data);
    }

    /** @param array<string, mixed> $data */
    public function tavily(array $data): array|string|null
    {
        return $this->client->post('/api/search/tavily', $data);
    }

    /** @param array<string, mixed> $data */
    public function serper(array $data): array|string|null
    {
        return $this->client->post('/api/search/serper', $data);
    }

    /** @param array<string, mixed> $data */
    public function zai(array $data): array|string|null
    {
        return $this->client->post('/api/search/zai', $data);
    }

    /** @param array<string, mixed> $data */
    public function transcript(array $data): array|string|null
    {
        return $this->client->post('/api/search/transcript', $data);
    }

    /** @param array<string, mixed> $data */
    public function visit(array $data): array|string|null
    {
        return $this->client->post('/api/search/visit', $data);
    }

    /** @param array<string, mixed> $data */
    public function koboldCpp(array $data): array|string|null
    {
        return $this->client->post('/api/search/koboldcpp', $data);
    }
}
