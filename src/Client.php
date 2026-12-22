<?php

declare(strict_types=1);

namespace SillyTavern\SDK;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Exception\GuzzleException;
use SillyTavern\SDK\Exception\ApiException;
use SillyTavern\SDK\Exception\AuthenticationException;
use SillyTavern\SDK\Exception\SillyTavernException;
use SillyTavern\SDK\Resource\AbstractResource;

/**
 * The main entry point of the SillyTavern SDK.
 *
 * Handles the low-level HTTP transport, session cookies and the CSRF token
 * required by SillyTavern, and exposes resource objects for each API group.
 *
 * <code>
 * $client = new Client('http://192.168.1.120:8000');
 * $client->login('handle', 'password'); // skip for anonymous / default-user setups
 * $characters = $client->characters()->all();
 * </code>
 */
class Client
{
    private const DEFAULT_SHARED_IDLE_TTL = 1800;

    /** Reserved shared-pool name used by the single-account shortcut. */
    private const SINGLE_ACCOUNT_NAME = '__single_account__';

    /**
     * Named shared Client instances.
     *
     * @var array<string, array{
     *     client: self,
     *     base_url: string,
     *     options: array<string, mixed>,
     *     fingerprint: string,
     *     ttl: int,
     *     last_used_at: float
     * }>
     */
    private static array $sharedClients = [];

    /** @var list<string> Default case-insensitive regexes for upstream moderation rejections. */
    public const DEFAULT_REJECTED_REPLY_PATTERNS = [
        '/inappropriate\s+input\s*\/\s*output\s+rejected(?:\s+for\s+security\s+reasons)?[.!。]*/i',
        '/rejected\s+for\s+security\s+reasons[.!。]*/i',
    ];

    /** Strip matched rejection text from the reply and return the rest (default). */
    public const REJECT_MODE_STRIP = 'strip';

    /** Throw ContentRejectedException; the rejected text is never saved. */
    public const REJECT_MODE_THROW = 'throw';

    /** Return a replacement string instead of the original reply. */
    public const REJECT_MODE_REPLACE = 'replace';

    /**
     * Only Unicode letters (incl. Chinese), digits, underscore and hyphen are
     * allowed in chat file names. Everything else is stripped.
     */
    public const CHAT_FILENAME_ALLOWED_PATTERN = '/[^\p{L}\p{N}_-]/u';

    private readonly string $baseUrl;
    private readonly HttpClient $http;
    private readonly CookieJar $cookieJar;
    private ?string $csrfToken = null;
    private bool $csrfFetched = false;
    private bool $loggedIn = false;
    private ?string $sharedName = null;

    /** @var list<string> */
    private array $rejectedReplyPatterns = self::DEFAULT_REJECTED_REPLY_PATTERNS;

    private string $rejectedReplyMode = self::REJECT_MODE_STRIP;

    private string $rejectedReplyReplacement = '';

    /** @var array<string, AbstractResource> */
    private array $resources = [];

    /**
     * @param string                $baseUrl    e.g. http://192.168.1.120:8000 (no trailing /api)
     * @param array<string, mixed>  $options    Guzzle client options (timeout, verify, headers, ...)
     *                                          plus optional "rejected_reply_patterns" => list<string> of regexes,
     *                                          "rejected_reply_mode" => "strip"|"throw"|"replace",
     *                                          "rejected_reply_replacement" => string
     */
    public function __construct(
        string $baseUrl,
        array $options = [],
    ) {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->cookieJar = new CookieJar();

        if (array_key_exists('rejected_reply_patterns', $options)) {
            $patterns = $options['rejected_reply_patterns'];
            if (!is_array($patterns)) {
                throw new SillyTavernException('rejected_reply_patterns must be an array of regex strings.');
            }
            $this->setRejectedReplyPatterns($patterns);
            unset($options['rejected_reply_patterns']);
        }

        if (array_key_exists('rejected_reply_mode', $options)) {
            $this->setRejectedReplyMode((string) $options['rejected_reply_mode']);
            unset($options['rejected_reply_mode']);
        }

        if (array_key_exists('rejected_reply_replacement', $options)) {
            $this->setRejectedReplyReplacement((string) $options['rejected_reply_replacement']);
            unset($options['rejected_reply_replacement']);
        }

        $defaults = [
            'base_uri' => $this->baseUrl . '/',
            'cookies' => $this->cookieJar,
            'http_errors' => false,
            'timeout' => 300,
            'headers' => [
                'Accept' => 'application/json',
                'User-Agent' => 'sillytavern-php-sdk/1.0',
            ],
        ];

        $this->http = new HttpClient(array_replace_recursive($defaults, $options));
    }

    /**
     * @return list<string>
     */
    public function getRejectedReplyPatterns(): array
    {
        return $this->rejectedReplyPatterns;
    }

    /**
     * Replace the regexes used to detect upstream moderation rejections.
     * Set to an empty array to disable this guard.
     *
     * @param array<mixed> $patterns
     */
    public function setRejectedReplyPatterns(array $patterns): void
    {
        $normalized = [];
        foreach ($patterns as $pattern) {
            if (!is_string($pattern) || $pattern === '') {
                throw new SillyTavernException('Each rejected_reply_patterns entry must be a non-empty string.');
            }
            if (@preg_match($pattern, '') === false) {
                throw new SillyTavernException(sprintf('Invalid rejected_reply_patterns regex: %s', $pattern));
            }
            $normalized[] = $pattern;
        }

        $this->rejectedReplyPatterns = $normalized;
    }

    public function getRejectedReplyMode(): string
    {
        return $this->rejectedReplyMode;
    }

    public function setRejectedReplyMode(string $mode): void
    {
        if (
            $mode !== self::REJECT_MODE_STRIP
            && $mode !== self::REJECT_MODE_THROW
            && $mode !== self::REJECT_MODE_REPLACE
        ) {
            throw new SillyTavernException(
                sprintf(
                    'rejected_reply_mode must be "%s", "%s" or "%s".',
                    self::REJECT_MODE_STRIP,
                    self::REJECT_MODE_THROW,
                    self::REJECT_MODE_REPLACE
                )
            );
        }

        $this->rejectedReplyMode = $mode;
    }

    public function getRejectedReplyReplacement(): string
    {
        return $this->rejectedReplyReplacement;
    }

    public function setRejectedReplyReplacement(string $replacement): void
    {
        $this->rejectedReplyReplacement = $replacement;
    }

    /**
     * Normalize a chat file name (without .jsonl) to characters safe for both
     * SillyTavern and URLs: Unicode letters (incl. Chinese), digits, "_" and "-".
     * Also strips a trailing ".jsonl" if callers accidentally pass one.
     *
     * @throws SillyTavernException when a non-empty input has no allowed characters left
     */
    public static function sanitizeChatFilename(string $file): string
    {
        $file = trim($file);
        if ($file === '') {
            return '';
        }

        $file = preg_replace('/\.jsonl$/i', '', $file) ?? $file;
        $cleaned = preg_replace(self::CHAT_FILENAME_ALLOWED_PATTERN, '', $file) ?? $file;

        if ($cleaned === '') {
            throw new SillyTavernException(
                sprintf('Chat file name "%s" contains no allowed characters (letters, digits, _, -).', $file)
            );
        }

        return $cleaned;
    }

    /**
     * Get a named shared Client instance.
     *
     * The default idle TTL is 1800 seconds (30 minutes). If $idleTtl is null
     * and the entry already exists, its current TTL is preserved. If $idleTtl
     * is 0, automatic expiry is disabled for that entry.
     *
     * @param string                $name     Instance name, e.g. "default" or "user-1001".
     * @param string                $baseUrl  SillyTavern base URL. Required on first creation.
     * @param array<string, mixed>  $options  Guzzle client options.
     * @param int|null              $idleTtl  Idle TTL in seconds. null means default/preserve.
     */
    public static function shared(
        string $name,
        string $baseUrl = '',
        array $options = [],
        ?int $idleTtl = null
    ): self {
        if ($name === '') {
            throw new SillyTavernException('Shared client name must not be empty.');
        }

        if ($idleTtl !== null && $idleTtl < 0) {
            throw new SillyTavernException('Shared client idle TTL must be >= 0.');
        }

        $now = microtime(true);
        $fingerprint = $baseUrl !== ''
            ? self::sharedFingerprint($baseUrl, $options)
            : '';
        $createBaseUrl = $baseUrl;
        $createOptions = $options;
        $createTtl = $idleTtl ?? self::DEFAULT_SHARED_IDLE_TTL;

        if (isset(self::$sharedClients[$name])) {
            $entry = &self::$sharedClients[$name];

            if ($fingerprint !== '' && $fingerprint !== $entry['fingerprint']) {
                throw new SillyTavernException(
                    sprintf('Shared client "%s" already exists with a different base URL or options.', $name)
                );
            }

            if ($idleTtl !== null) {
                $entry['ttl'] = $idleTtl;
            }

            $expired = $entry['ttl'] > 0 && ($now - $entry['last_used_at']) >= $entry['ttl'];

            if ($expired) {
                $createBaseUrl = $entry['base_url'];
                $createOptions = $entry['options'];
                $createTtl = $idleTtl ?? $entry['ttl'];

                unset(self::$sharedClients[$name]);
            } else {
                $entry['last_used_at'] = $now;

                return $entry['client'];
            }
        }

        if ($createBaseUrl === '') {
            throw new SillyTavernException(
                sprintf('Shared client "%s" does not exist; base URL is required to create it.', $name)
            );
        }

        $client = new self($createBaseUrl, $createOptions);
        $client->sharedName = $name;

        self::$sharedClients[$name] = [
            'client' => $client,
            'base_url' => rtrim($createBaseUrl, '/'),
            'options' => $createOptions,
            'fingerprint' => self::sharedFingerprint($createBaseUrl, $createOptions),
            'ttl' => $createTtl,
            'last_used_at' => $now,
        ];

        return $client;
    }

    /** Forget one named shared Client instance. */
    public static function forget(string $name): void
    {
        unset(self::$sharedClients[$name]);
    }

    /**
     * Get the shared Client for single-account (default-user) SillyTavern setups.
     *
     * This is a convenience wrapper around shared() using a reserved name, so
     * every caller in the same process gets the exact same Client instance.
     * Use it when all business users map to one SillyTavern account and isolate
     * their conversations with unique file_name values instead.
     *
     * The first call creates the Client (baseUrl required). Later calls with no
     * arguments return the same instance. All shared-pool rules apply: default
     * idle TTL 1800s, custom $idleTtl override, 0 disables expiry, and a
     * different baseUrl/options on an existing instance throws.
     *
     * @param string                $baseUrl  SillyTavern base URL. Required on first creation.
     * @param array<string, mixed>  $options  Guzzle client options.
     * @param int|null              $idleTtl  Idle TTL in seconds. null means default/preserve.
     */
    public static function singleAccount(
        string $baseUrl = '',
        array $options = [],
        ?int $idleTtl = null
    ): self {
        return self::shared(self::SINGLE_ACCOUNT_NAME, $baseUrl, $options, $idleTtl);
    }

    /** Forget the single-account shared Client instance. */
    public static function forgetSingleAccount(): void
    {
        self::forget(self::SINGLE_ACCOUNT_NAME);
    }

    /** Forget all named shared Client instances. */
    public static function clearShared(): void
    {
        self::$sharedClients = [];
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function sharedFingerprint(string $baseUrl, array $options): string
    {
        return hash('sha256', serialize([rtrim($baseUrl, '/'), $options]));
    }

    private function touchSharedEntry(): void
    {
        if ($this->sharedName === null || !isset(self::$sharedClients[$this->sharedName])) {
            return;
        }

        $entry = &self::$sharedClients[$this->sharedName];

        if ($entry['client'] === $this) {
            $entry['last_used_at'] = microtime(true);
        }
    }

    /**
     * Fetch the CSRF token and establish a session cookie.
     * Called automatically on the first request if not already done.
     */
    public function initialize(): void
    {
        if ($this->csrfFetched) {
            return;
        }

        try {
            $response = $this->http->get('csrf-token', ['timeout' => 15]);
        } catch (GuzzleException $e) {
            throw new SillyTavernException('Failed to fetch CSRF token: ' . $e->getMessage(), 0, $e);
        }

        $status = $response->getStatusCode();
        if ($status < 200 || $status >= 300) {
            throw new AuthenticationException(
                'Failed to initialize session (HTTP ' . $status . '): ' . $response->getBody()->getContents()
            );
        }

        $data = $this->decode($response->getBody()->getContents());
        $token = $data['token'] ?? null;

        if (!is_string($token) || $token === '') {
            throw new AuthenticationException('CSRF token missing from server response.');
        }

        $this->csrfToken = $token;
        $this->csrfFetched = true;
    }

    /**
     * Log in to a multi-user SillyTavern instance.
     * Not needed for single-user / default-user setups.
     *
     * @return array<string, mixed> the login response (e.g. ['handle' => '...'])
     */
    public function login(string $handle, string $password): array
    {
        $this->initialize();

        $response = $this->requestRaw('POST', '/api/users/login', [
            'handle' => $handle,
            'password' => $password,
        ]);

        if ($response->getStatusCode() !== 200) {
            $body = $response->getBody()->getContents();
            throw new AuthenticationException(
                'Login failed (HTTP ' . $response->getStatusCode() . '): ' . $body
            );
        }

        $this->loggedIn = true;

        return $this->decode($response->getBody()->getContents());
    }

    /**
     * Log out of the current session.
     */
    public function logout(): void
    {
        if (!$this->loggedIn) {
            return;
        }

        try {
            $this->post('/api/users/logout');
        } catch (SillyTavernException) {
            // ignore errors during logout
        }

        $this->loggedIn = false;
        $this->csrfFetched = false;
        $this->csrfToken = null;
        $this->cookieJar->clear();
    }

    public function isLoggedIn(): bool
    {
        return $this->loggedIn;
    }

    /**
     * Send a request and return the decoded response (arrays for JSON, raw string otherwise).
     *
     * @param array<string, mixed>|null  $body
     * @param array<string, mixed>       $options
     *
     * @return array<mixed>|string|null
     */
    public function request(string $method, string $path, ?array $body = null, array $options = []): array|string|null
    {
        $response = $this->requestRaw($method, $path, $body, $options);
        $contents = $response->getBody()->getContents();

        if ($contents === '') {
            return null;
        }

        return $this->decode($contents);
    }

    /**
     * Send a request and return the raw PSR-7 response.
     *
     * @param array<string, mixed>|null  $body
     * @param array<string, mixed>       $options
     */
    public function requestRaw(string $method, string $path, ?array $body = null, array $options = []): \Psr\Http\Message\ResponseInterface
    {
        $this->touchSharedEntry();

        // Establish the CSRF session automatically before the first request.
        // initialize() uses the raw HTTP client directly, so this cannot recurse.
        $this->initialize();

        if ($this->csrfFetched && $this->csrfToken !== null) {
            $headers = $options['headers'] ?? [];
            $headers['x-csrf-token'] = $this->csrfToken;
            $options['headers'] = $headers;
        }

        if ($body !== null) {
            $options['json'] = $body;
        }

        try {
            $response = $this->http->request(strtoupper($method), ltrim($path, '/'), $options);
        } catch (GuzzleException $e) {
            throw new SillyTavernException(
                sprintf('Request %s %s failed: %s', $method, $path, $e->getMessage()),
                0,
                $e
            );
        }

        $status = $response->getStatusCode();
        if ($status < 200 || $status >= 300) {
            $contents = $response->getBody()->getContents();
            $errorData = $this->decode($contents);
            $message = is_array($errorData) && array_key_exists('error', $errorData)
                ? self::stringifyError($errorData['error'])
                : sprintf('SillyTavern API error (HTTP %d): %s', $status, $contents);

            throw new ApiException($message, $status, $contents);
        }

        return $response;
    }

    public function get(string $path, array $options = []): array|string|null
    {
        return $this->request('GET', $path, null, $options);
    }

    public function post(string $path, array $body = [], array $options = []): array|string|null
    {
        return $this->request('POST', $path, $body, $options);
    }

    public function delete(string $path, array $body = [], array $options = []): array|string|null
    {
        return $this->request('DELETE', $path, $body, $options);
    }

    /**
     * @return array<mixed>|string|null
     */
    private function decode(string $contents): array|string|null
    {
        $data = json_decode($contents, true);

        return is_array($data) ? $data : $contents;
    }

    /**
     * Convert an arbitrary API "error" value into a safe, readable string.
     *
     * SillyTavern/OpenAI-style errors may be a scalar, or a structured object
     * such as {"message": "...", "code": "..."}. Casting an array directly to
     * string emits an E_WARNING, which webman's error handler promotes to an
     * ErrorException. This method extracts the human-readable message when
     * present and falls back to a JSON representation otherwise.
     */
    private static function stringifyError(mixed $error): string
    {
        if (is_array($error)) {
            if (isset($error['message']) && is_scalar($error['message'])) {
                return (string) $error['message'];
            }

            $encoded = json_encode($error, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return is_string($encoded) ? $encoded : 'Unknown API error';
        }

        if (is_scalar($error)) {
            return (string) $error;
        }

        if ($error === null) {
            return 'null';
        }

        $encoded = json_encode($error, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return is_string($encoded) ? $encoded : 'Unknown API error';
    }

    /**
     * Get a resource object (lazily instantiated and cached).
     *
     * @template T of AbstractResource
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function resource(string $class): AbstractResource
    {
        if (!isset($this->resources[$class])) {
            $this->resources[$class] = new $class($this);
        }

        /** @var T */
        return $this->resources[$class];
    }

    public function users(): Resource\UsersResource
    {
        return $this->resource(Resource\UsersResource::class);
    }

    public function characters(): Resource\CharactersResource
    {
        return $this->resource(Resource\CharactersResource::class);
    }

    public function chats(): Resource\ChatsResource
    {
        return $this->resource(Resource\ChatsResource::class);
    }

    public function groups(): Resource\GroupsResource
    {
        return $this->resource(Resource\GroupsResource::class);
    }

    public function worldInfo(): Resource\WorldInfoResource
    {
        return $this->resource(Resource\WorldInfoResource::class);
    }

    public function presets(): Resource\PresetsResource
    {
        return $this->resource(Resource\PresetsResource::class);
    }

    public function settings(): Resource\SettingsResource
    {
        return $this->resource(Resource\SettingsResource::class);
    }

    public function secrets(): Resource\SecretsResource
    {
        return $this->resource(Resource\SecretsResource::class);
    }

    public function backend(): Resource\BackendResource
    {
        return $this->resource(Resource\BackendResource::class);
    }

    public function conversation(): Resource\ConversationResource
    {
        return $this->resource(Resource\ConversationResource::class);
    }

    /**
     * High-level shortcut for sendMessageAndSave().
     *
     * @param array<string, mixed> $generation
     * @param array<string, mixed> $requestOptions
     *
     * @return array<string, mixed>
     */
    public function sendMessageAndSave(
        string $avatar,
        string $file,
        string $userInput,
        array $generation = [],
        array $requestOptions = []
    ): array {
        return $this->conversation()->sendMessageAndSave(
            $avatar,
            $file,
            $userInput,
            $generation,
            $requestOptions
        );
    }

    public function images(): Resource\ImagesResource
    {
        return $this->resource(Resource\ImagesResource::class);
    }

    public function files(): Resource\FilesResource
    {
        return $this->resource(Resource\FilesResource::class);
    }

    public function extensions(): Resource\ExtensionsResource
    {
        return $this->resource(Resource\ExtensionsResource::class);
    }

    public function vectors(): Resource\VectorsResource
    {
        return $this->resource(Resource\VectorsResource::class);
    }

    public function search(): Resource\SearchResource
    {
        return $this->resource(Resource\SearchResource::class);
    }

    public function utility(): Resource\UtilityResource
    {
        return $this->resource(Resource\UtilityResource::class);
    }
}
