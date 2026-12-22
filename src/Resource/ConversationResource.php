<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Resource;

use SillyTavern\SDK\Client;
use SillyTavern\SDK\Exception\ContentRejectedException;
use SillyTavern\SDK\Exception\SillyTavernException;

/**
 * High-level helpers that combine multiple low-level SillyTavern endpoints.
 *
 * These methods are orchestration helpers: they call generation, read/save
 * chats, and return a convenient result. They do not add new API endpoints.
 */
class ConversationResource extends AbstractResource
{
    /**
     * Send a user message to the model and save both the user message and the
     * generated assistant reply into a SillyTavern chat file.
     *
     * Reserved keys inside $generation (used by this helper, not sent to the
     * backend): request_id, system_prompt, user_name, assistant_name,
     * history_limit.
     *
     * @param string               $avatar         Character avatar file name, e.g. "小瑶.png".
     * @param string               $file           Chat file name without .jsonl. Empty string creates a new one.
     * @param string               $userInput      The message text sent by the user.
     * @param array<string, mixed> $generation     Low-level chatGenerate payload plus helper options.
     * @param array<string, mixed> $requestOptions Guzzle request options for this generation call.
     *
     * @return array{
     *     avatar: string,
     *     file: string,
     *     reply: string,
     *     request_id: string,
     *     idempotent_hit: bool,
     *     messages_sent: array<int, array<string, string>>,
     *     chat: array<int, mixed>,
     *     generation_response: array<string, mixed>|string|null,
     *     save_response: array<string, mixed>|string|null
     * }
     */
    public function sendMessageAndSave(
        string $avatar,
        string $file,
        string $userInput,
        array $generation = [],
        array $requestOptions = []
    ): array {
        if ($avatar === '') {
            throw new SillyTavernException('Avatar must not be empty.');
        }

        if ($userInput === '') {
            throw new SillyTavernException('User input must not be empty.');
        }

        if ($file === '') {
            $file = 'session_' . (string) round(microtime(true) * 1000);
        } else {
            $file = Client::sanitizeChatFilename($file);
        }

        if (array_key_exists('request_id', $generation)) {
            if (!is_string($generation['request_id']) || $generation['request_id'] === '') {
                throw new SillyTavernException('request_id must be a non-empty string.');
            }

            $requestId = $generation['request_id'];
        } else {
            $requestId = 'req_' . gmdate('YmdHis') . '_' . bin2hex(random_bytes(6));
        }

        // Helper-only options must not leak into the generation API payload.
        $systemPrompt = isset($generation['system_prompt']) && is_string($generation['system_prompt'])
            ? $generation['system_prompt']
            : '';
        $userName = isset($generation['user_name']) && is_string($generation['user_name']) && $generation['user_name'] !== ''
            ? $generation['user_name']
            : '你';
        $assistantName = isset($generation['assistant_name']) && is_string($generation['assistant_name']) && $generation['assistant_name'] !== ''
            ? $generation['assistant_name']
            : '';
        $historyLimit = isset($generation['history_limit']) && is_numeric($generation['history_limit'])
            ? max(0, (int) $generation['history_limit'])
            : 50;

        unset(
            $generation['request_id'],
            $generation['system_prompt'],
            $generation['user_name'],
            $generation['assistant_name'],
            $generation['history_limit'],
            $generation['messages']
        );

        // 1. Fetch the character card for the system prompt and display name.
        $character = $this->client->characters()->get($avatar);
        $card = is_array($character) ? $character : [];

        foreach (['json_data', 'data'] as $nestedKey) {
            if (isset($card[$nestedKey]) && is_array($card[$nestedKey])) {
                $card = array_replace($card, $card[$nestedKey]);
            }
        }

        $characterName = isset($card['name']) && is_string($card['name']) && $card['name'] !== ''
            ? $card['name']
            : $avatar;

        if ($assistantName === '') {
            $assistantName = $characterName;
        }

        // 2. Read current chat history. save() overwrites the whole file,
        //    so we must keep the existing rows and append new rows.
        $history = $this->client->chats()->get([
            'avatar_url' => $avatar,
            'file_name' => $file,
        ]);

        $chat = is_array($history) ? $history : [];

        // Idempotency: if a previous call already saved the AI reply for this
        // request_id, return it instead of generating and saving it again.
        $savedReply = $this->findSavedAssistantReply($chat, $requestId);
        if ($savedReply !== null) {
            return [
                'avatar' => $avatar,
                'file' => $file,
                'reply' => $savedReply,
                'request_id' => $requestId,
                'idempotent_hit' => true,
                'messages_sent' => [],
                'chat' => $chat,
                'generation_response' => null,
                'save_response' => null,
            ];
        }

        $userAlreadySaved = $this->hasSavedUserMessage($chat, $requestId);

        // 3. Build the OpenAI-compatible messages array.
        $messages = [];

        if ($systemPrompt === '') {
            $systemPrompt = $this->buildSystemPrompt($card, $characterName);
        }

        if ($systemPrompt !== '') {
            $messages[] = [
                'role' => 'system',
                'content' => $systemPrompt,
            ];
        }

        $historyMessages = [];

        foreach ($chat as $row) {
            if (!is_array($row) || !array_key_exists('mes', $row)) {
                continue;
            }

            if (!empty($row['is_system'])) {
                $role = 'system';
            } elseif (!empty($row['is_user'])) {
                $role = 'user';
            } else {
                $role = 'assistant';
            }

            $historyMessages[] = [
                'role' => $role,
                'content' => is_string($row['mes']) ? $row['mes'] : (string) $row['mes'],
            ];
        }

        if ($historyLimit > 0) {
            $historyMessages = array_slice($historyMessages, -$historyLimit);
        } else {
            $historyMessages = [];
        }

        foreach ($historyMessages as $message) {
            $messages[] = $message;
        }

        if (!$userAlreadySaved) {
            $messages[] = [
                'role' => 'user',
                'content' => $userInput,
            ];
        }

        // 4. Call the low-level generation endpoint.
        $payload = array_replace_recursive([
            'chat_completion_source' => 'openai',
            'stream' => false,
            'max_tokens' => 1024,
            'temperature' => 0.7,
            'top_p' => 0.9,
        ], $generation);

        if (!isset($payload['model']) || !is_string($payload['model']) || $payload['model'] === '') {
            throw new SillyTavernException(
                'Generation config must contain a non-empty "model" value.'
            );
        }

        // This high-level helper needs a complete reply, not an SSE stream.
        $payload['stream'] = false;
        $payload['messages'] = $messages;

        $generationResponse = $this->client->backend()->chatGenerate($payload, $requestOptions);
        $reply = $this->extractReply($generationResponse);

        // 5. Append user + assistant messages to the original chat file.
        $now = date('c');
        $messageMeta = [
            'request_id' => $requestId,
            'client' => 'php-sdk',
        ];

        if (!$userAlreadySaved) {
            $chat[] = [
                'name' => $userName,
                'is_user' => true,
                'is_system' => false,
                'mes' => $userInput,
                'send_date' => $now,
                'extra' => $messageMeta,
            ];
        }

        $chat[] = [
            'name' => $assistantName,
            'is_user' => false,
            'is_system' => false,
            'mes' => $reply,
            'send_date' => $now,
            'extra' => $messageMeta,
        ];

        $saveResponse = $this->client->chats()->save([
            'avatar_url' => $avatar,
            'file_name' => $file,
            'chat' => $chat,
        ]);

        return [
            'avatar' => $avatar,
            'file' => $file,
            'reply' => $reply,
            'request_id' => $requestId,
            'idempotent_hit' => false,
            'messages_sent' => $messages,
            'chat' => $chat,
            'generation_response' => $generationResponse,
            'save_response' => $saveResponse,
        ];
    }

    /**
     * @param array<int, mixed> $chat
     */
    private function findSavedAssistantReply(array $chat, string $requestId): ?string
    {
        $reply = null;

        foreach ($chat as $row) {
            if (!is_array($row) || !$this->rowMatchesRequestId($row, $requestId)) {
                continue;
            }

            if (!empty($row['is_user']) || !empty($row['is_system'])) {
                continue;
            }

            if (!array_key_exists('mes', $row) || !is_string($row['mes']) || $row['mes'] === '') {
                continue;
            }

            $reply = $row['mes'];
        }

        return $reply;
    }

    /**
     * @param array<int, mixed> $chat
     */
    private function hasSavedUserMessage(array $chat, string $requestId): bool
    {
        foreach ($chat as $row) {
            if (!is_array($row) || !$this->rowMatchesRequestId($row, $requestId)) {
                continue;
            }

            if (!empty($row['is_user']) && array_key_exists('mes', $row)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function rowMatchesRequestId(array $row, string $requestId): bool
    {
        if (
            isset($row['extra'])
            && is_array($row['extra'])
            && ($row['extra']['request_id'] ?? null) === $requestId
        ) {
            return true;
        }

        return ($row['request_id'] ?? null) === $requestId;
    }

    /**
     * @param array<string, mixed> $card
     */
    private function buildSystemPrompt(array $card, string $characterName): string
    {
        $lines = [
            sprintf('你正在扮演角色「%s」。请始终保持角色设定、说话风格和世界观，不要跳出角色。', $characterName),
        ];

        foreach (['description', 'personality', 'scenario'] as $key) {
            if (isset($card[$key]) && is_string($card[$key]) && trim($card[$key]) !== '') {
                $lines[] = trim($card[$key]);
            }
        }

        return implode("\n\n", $lines);
    }

    /**
     * @param array<mixed>|string|null $response
     */
    private function extractReply(array|string|null $response): string
    {
        if (is_string($response)) {
            $decoded = json_decode($response, true);
            $response = is_array($decoded) ? $decoded : null;
        }

        if (!is_array($response)) {
            throw new SillyTavernException('Generation response is empty or not JSON.');
        }

        if (isset($response['error'])) {
            $error = $response['error'];
            if (is_array($error) && isset($error['message']) && is_scalar($error['message'])) {
                $message = (string) $error['message'];
                $replaced = $this->filterRejected($message);
                if ($replaced !== null) {
                    return $replaced;
                }

                throw new SillyTavernException('Generation failed: ' . $message);
            }

            $detail = is_scalar($error)
                ? (string) $error
                : json_encode($error, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $detail = $detail === false ? 'Unknown error' : $detail;
            $replaced = $this->filterRejected($detail);
            if ($replaced !== null) {
                return $replaced;
            }

            throw new SillyTavernException('Generation failed: ' . $detail);
        }

        $choices = $response['choices'] ?? null;

        if (!is_array($choices) || !isset($choices[0]) || !is_array($choices[0])) {
            throw new SillyTavernException('Generation response does not contain choices[0].');
        }

        $choice = $choices[0];

        if (isset($choice['message']) && is_array($choice['message']) && array_key_exists('content', $choice['message'])) {
            $reply = $this->normalizeContent($choice['message']['content']);
            if ($reply !== '') {
                $replaced = $this->filterRejected($reply);

                return $replaced ?? $reply;
            }
        }

        if (array_key_exists('text', $choice)) {
            $reply = $this->normalizeContent($choice['text']);
            if ($reply !== '') {
                $replaced = $this->filterRejected($reply);

                return $replaced ?? $reply;
            }
        }

        throw new SillyTavernException('Generation response does not contain assistant content.');
    }

    /**
     * Returns null when the reply does not match any rejection pattern.
     * In strip mode (default), removes the matched rejection text and returns
     * the remainder; in throw mode, raises ContentRejectedException; in replace
     * mode, returns the configured replacement text.
     */
    private function filterRejected(string $reply): ?string
    {
        $patterns = $this->client->getRejectedReplyPatterns();
        if ($patterns === []) {
            return null;
        }

        $matched = false;
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $reply) === 1) {
                $matched = true;
                break;
            }
        }

        if (!$matched) {
            return null;
        }

        $mode = $this->client->getRejectedReplyMode();

        if ($mode === Client::REJECT_MODE_THROW) {
            throw new ContentRejectedException(
                'Generation rejected by upstream content moderation.',
                $reply
            );
        }

        if ($mode === Client::REJECT_MODE_REPLACE) {
            return $this->client->getRejectedReplyReplacement();
        }

        // strip mode: remove all matched rejection text, keep the rest
        $cleaned = $reply;
        foreach ($patterns as $pattern) {
            $cleaned = preg_replace($pattern, '', $cleaned) ?? $cleaned;
        }
        $cleaned = preg_replace('/\n{3,}/', "\n\n", $cleaned) ?? $cleaned;

        return trim($cleaned);
    }

    private function normalizeContent(mixed $content): string
    {
        if (is_string($content)) {
            return trim($content);
        }

        if (!is_array($content)) {
            return '';
        }

        $parts = [];

        foreach ($content as $part) {
            if (is_string($part)) {
                $parts[] = $part;
                continue;
            }

            if (!is_array($part)) {
                continue;
            }

            if (isset($part['text']) && is_string($part['text'])) {
                $parts[] = $part['text'];
                continue;
            }

            if (isset($part['content']) && is_string($part['content'])) {
                $parts[] = $part['content'];
            }
        }

        return trim(implode("\n", $parts));
    }
}
