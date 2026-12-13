<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Resource;

/**
 * Text generation / model backend endpoints.
 *
 * Groups the common completion endpoints plus status helpers for the
 * major backends (OpenAI-compatible, KoboldCpp, TextGenWebUI, NovelAI, ...).
 */
class BackendResource extends AbstractResource
{
    // ---- chat completions (primary generation endpoint) ----

    /**
     * Send a chat completion request. The payload mirrors the SillyTavern UI request body.
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed> $options Guzzle request options, e.g. ['timeout' => 300].
     */
    public function chatGenerate(array $data, array $options = []): array|string|null
    {
        return $this->client->post('/api/backends/chat-completions/generate', $data, $options);
    }

    public function chatStatus(array $data = []): array|string|null
    {
        return $this->client->post('/api/backends/chat-completions/status', $data);
    }

    public function chatProcess(array $data): array|string|null
    {
        return $this->client->post('/api/backends/chat-completions/process', $data);
    }

    public function chatBias(array $data): array|string|null
    {
        return $this->client->post('/api/backends/chat-completions/bias', $data);
    }

    // ---- text completions ----

    public function textGenerate(array $data): array|string|null
    {
        return $this->client->post('/api/backends/text-completions/generate', $data);
    }

    public function textStatus(array $data = []): array|string|null
    {
        return $this->client->post('/api/backends/text-completions/status', $data);
    }

    public function textProps(array $data = []): array|string|null
    {
        return $this->client->post('/api/backends/text-completions/props', $data);
    }

    // ---- kobold ----

    public function koboldGenerate(array $data): array|string|null
    {
        return $this->client->post('/api/backends/kobold/generate', $data);
    }

    public function koboldStatus(array $data = []): array|string|null
    {
        return $this->client->post('/api/backends/kobold/status', $data);
    }

    public function koboldEmbed(array $data): array|string|null
    {
        return $this->client->post('/api/backends/kobold/embed', $data);
    }

    public function koboldTranscribe(array $data): array|string|null
    {
        return $this->client->post('/api/backends/kobold/transcribe-audio', $data);
    }

    // ---- other text backends ----

    public function novelAiGenerate(array $data): array|string|null
    {
        return $this->client->post('/api/novelai/generate', $data);
    }

    public function novelAiStatus(array $data = []): array|string|null
    {
        return $this->client->post('/api/novelai/status', $data);
    }

    public function hordeGenerate(array $data): array|string|null
    {
        return $this->client->post('/api/horde/generate-text', $data);
    }

    public function hordeStatus(array $data = []): array|string|null
    {
        return $this->client->post('/api/horde/status', $data);
    }

    public function hordeTextModels(): array|string|null
    {
        return $this->client->post('/api/horde/text-models');
    }

    public function hordeTextWorkers(): array|string|null
    {
        return $this->client->post('/api/horde/text-workers');
    }

    public function hordeTaskStatus(array $data): array|string|null
    {
        return $this->client->post('/api/horde/task-status', $data);
    }

    public function hordeCancelTask(array $data): array|string|null
    {
        return $this->client->post('/api/horde/cancel-task', $data);
    }

    // ---- OpenAI-compatible helpers ----

    public function openAiGenerateImage(array $data): array|string|null
    {
        return $this->client->post('/api/openai/generate-image', $data);
    }

    public function openAiGenerateVideo(array $data): array|string|null
    {
        return $this->client->post('/api/openai/generate-video', $data);
    }

    public function openAiCaptionImage(array $data): array|string|null
    {
        return $this->client->post('/api/openai/caption-image', $data);
    }

    public function openAiGenerateVoice(array $data): array|string|null
    {
        return $this->client->post('/api/openai/generate-voice', $data);
    }

    public function openAiTranscribeAudio(array $data): array|string|null
    {
        return $this->client->post('/api/openai/transcribe-audio', $data);
    }

    // ---- OpenRouter ----

    public function openRouterModelsProviders(): array|string|null
    {
        return $this->client->post('/api/openrouter/models/providers');
    }

    public function openRouterCredits(): array|string|null
    {
        return $this->client->post('/api/openrouter/credits');
    }

    public function openRouterGenerateImage(array $data): array|string|null
    {
        return $this->client->post('/api/openrouter/image/generate', $data);
    }

    // ---- Azure / Anthropic / Google ----

    public function azureList(): array|string|null
    {
        return $this->client->post('/api/azure/list');
    }

    public function azureGenerate(array $data): array|string|null
    {
        return $this->client->post('/api/azure/generate', $data);
    }

    public function anthropicCaption(array $data): array|string|null
    {
        return $this->client->post('/api/anthropic/caption-image', $data);
    }

    public function googleGenerateImage(array $data): array|string|null
    {
        return $this->client->post('/api/google/generate-image', $data);
    }

    public function googleGenerateVoice(array $data): array|string|null
    {
        return $this->client->post('/api/google/generate-voice', $data);
    }

    // ---- Stable Diffusion ----

    public function sdGenerate(array $data): array|string|null
    {
        return $this->client->post('/api/sd/generate', $data);
    }

    public function sdPing(array $data = []): array|string|null
    {
        return $this->client->post('/api/sd/ping', $data);
    }

    public function sdSamplers(): array|string|null
    {
        return $this->client->post('/api/sd/samplers');
    }

    public function sdModels(): array|string|null
    {
        return $this->client->post('/api/sd/models');
    }

    public function sdSchedulers(): array|string|null
    {
        return $this->client->post('/api/sd/schedulers');
    }

    public function sdUpscalers(): array|string|null
    {
        return $this->client->post('/api/sd/upscalers');
    }

    public function hordeGenerateImage(array $data): array|string|null
    {
        return $this->client->post('/api/horde/generate-image', $data);
    }
}
