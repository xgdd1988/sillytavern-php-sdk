# SillyTavern PHP SDK

A PHP 8.1+ SDK for the [SillyTavern] HTTP API. It handles session cookies and CSRF tokens automatically, and exposes typed resource classes for the most commonly used endpoints.

## Requirements

- PHP 8.1 or newer
- Composer
- Guzzle 7 or 8 (installed automatically)

## Installation

```bash
composer require sillytavern/php-sdk
```

## Quick start

```php
<?php
require 'vendor/autoload.php';

use SillyTavern\SDK\Client;

$client = new Client('http://your-host:8000');

// Single-user (default-user) instances need no login.
// For multi-user instances, authenticate first:
$client->login('my-handle', 'my-password');

// List characters
$characters = $client->characters()->all();

// Get current user
$me = $client->users()->me();
```

> The base URL must **not** include `/api`.

## Authentication

SillyTavern protects its API with a CSRF token plus a session cookie. The SDK manages both:

- `initialize()` fetches `/csrf-token` and establishes the session cookie. This happens automatically before the first API call, but you can call it explicitly.
- `login($handle, $password)` posts to `/api/users/login` with the CSRF header and marks the session as authenticated.
- `logout()` clears cookies and token state.

If CSRF protection is disabled on the server (`--disable-csrf`), the token endpoint returns `"disabled"`, which the SDK accepts as a valid token.

### Creating users (admin only)

SillyTavern has no public self-registration. Creating a user requires an authenticated admin session. Both `handle` and `name` are required by the server; an empty password creates a passwordless account.

```php
$admin = new Client('http://your-host');
$admin->login('admin-handle', 'admin-password');

$result = $admin->users()->create(
    'alice',       // handle (the server slugifies it)
    'Alice',       // display name, required
    'secret123',   // password, optional
    false          // admin flag, optional
);
// ['handle' => 'alice']
```

A user can then log in with their own Client:

```php
$client = Client::shared('st-user-alice', 'http://your-host');
$client->login('alice', 'secret123');
```

`users()->slugify($text)` calls `/api/users/slugify` to preview how a handle would be normalized.

## Resource map

| Method | Endpoints group | Base path |
|--------|-----------------|-----------|
| `$client->users()` | Login, profile, admin user management | `/api/users` |
| `$client->characters()` | Character cards: create/edit/import/export… | `/api/characters` |
| `$client->chats()` | Chats and group chats | `/api/chats` |
| `$client->groups()` | Group management | `/api/groups` |
| `$client->worldInfo()` | World info entries | `/api/worldinfo` |
| `$client->presets()` | Generation presets | `/api/presets` |
| `$client->settings()` | Settings and snapshots | `/api/settings` |
| `$client->secrets()` | API key vault | `/api/secrets` |
| `$client->backend()` | Text generation and model backends | `/api/backends/*`, `/api/openai`, `/api/sd`, … |
| `$client->conversation()` | High-level helpers combining multiple endpoints | character + chats + generation |
| `$client->images()` | Images, backgrounds, avatars, sprites | `/api/images`, `/api/backgrounds`, … |
| `$client->files()` | File and asset endpoints | `/api/files`, `/api/assets` |
| `$client->extensions()` | Extensions, themes, UI, quick replies | `/api/extensions`, `/api/themes`, … |
| `$client->vectors()` | Vector store | `/api/vector` |
| `$client->search()` | Web search providers | `/api/search` |
| `$client->utility()` | Translation, speech, stats, backups, tokenizers… | various |

Every resource method maps to a real endpoint and returns the decoded JSON as an `array`, or the raw string body for non-JSON responses. `null` is returned for empty responses (e.g. `204 No Content`).

## Examples

### Generate a chat completion

```php
$reply = $client->backend()->chatGenerate([
    'messages' => [
        ['role' => 'system', 'content' => 'You are a helpful assistant.'],
        ['role' => 'user', 'content' => 'Hello!'],
    ],
    'chat_completion_source' => 'openai',
    'model' => 'gpt-4o-mini',
    'temperature' => 0.7,
]);
```

Payloads mirror the SillyTavern UI request bodies; pass whatever the endpoint expects as the array keyed by its API field names.

### Character operations

```php
$client->characters()->create([
    'ch_name' => 'Seraphina',
    'description' => 'A caring healer.',
    'file_name' => 'seraphina',
]);

$char = $client->characters()->get('seraphina.png');
$client->characters()->rename('seraphina.png', 'Seraphina v2');
```

### Chat operations

```php
$recent = $client->chats()->recent();
$chat = $client->chats()->get(['avatar_url' => 'seraphina.png', 'file_name' => 'main']);
```

### Send a message and save the AI reply

`sendMessageAndSave()` is a high-level helper. It reads the character card, reads the existing chat history, builds an OpenAI-compatible `messages` array, calls the generation endpoint, appends the user message and assistant reply, and finally saves the chat file back to SillyTavern.

```php
$requestId = 'req_' . time() . '_' . bin2hex(random_bytes(6));

$result = $client->sendMessageAndSave(
    'seraphina.png',
    'session_1765601234567',
    'How was your day?',
    [
        'request_id' => $requestId,
        'chat_completion_source' => 'openai',
        'reverse_proxy' => 'http://your-ollama-host:11434/v1',
        'proxy_password' => '',
        'model' => 'your-model-name:latest',
        'max_tokens' => 1024,
        'temperature' => 0.7,
    ],
    ['timeout' => 300]
);

echo $result['reply'];
```

The same method is available as:

```php
$result = $client->conversation()->sendMessageAndSave(...);
```

Reserved helper options you can put inside the generation array:

- `request_id`: stable idempotency key for one user send action. Stored as `extra.request_id` on both saved messages. If omitted, the SDK generates one automatically.
- `system_prompt`: override the auto-generated system prompt.
- `user_name`: display name for the saved user message; the SDK default is the Chinese word for "You".
- `assistant_name`: display name for the saved AI message, default to the character name.
- `history_limit`: number of recent history messages to include, default `50`.

These keys are consumed by the helper and are not sent to the model backend. The helper always uses `stream => false` because it needs a complete reply before saving.

For safe retries after network failures, generate `request_id` once in your business layer and reuse the same value on every retry. Before generating, the helper checks the saved chat history for an assistant reply with the same `request_id`. If found, it returns that reply directly and skips generation and saving.

The returned array contains:

```php
[
    'avatar' => 'seraphina.png',
    'file' => 'session_1765601234567',
    'reply' => 'AI reply content',
    'request_id' => 'req_1765617600000_abcd1234',
    'idempotent_hit' => false,
    'messages_sent' => [...],
    'chat' => [...],
    'generation_response' => [...],
    'save_response' => [...],
]
```

`idempotent_hit` is `true` when the result came from an already saved reply for the same `request_id`.

### Vector search

```php
$client->vectors()->insert(['text' => 'Some knowledge', 'metadata' => ['source' => 'doc']]);
$results = $client->vectors()->query(['query' => 'knowledge']);
```

### Token counting

```php
$count = $client->utility()->tokenCount('Hello world', 'openai');
```

### Printing a raw response

```php
use GuzzleHttp\Exception\GuzzleException;

$response = $client->requestRaw('POST', '/api/characters/all');
echo $response->getStatusCode();
```

## Error handling

All errors extend `SillyTavern\SDK\Exception\SillyTavernException`:

- `AuthenticationException` – failed to obtain CSRF token or failed login.
- `ApiException` – the server returned a 4xx/5xx response. Carries `statusCode`, `responseBody`, and `getErrorData()`.

```php
use SillyTavern\SDK\Exception\ApiException;
use SillyTavern\SDK\Exception\SillyTavernException;

try {
    $client->login('user', 'wrong');
} catch (SillyTavernException $e) {
    echo $e->getMessage();
}

try {
    $client->characters()->get('missing.png');
} catch (ApiException $e) {
    echo $e->statusCode;
    var_dump($e->getErrorData());
}
```

## Configuration

Guzzle options can be passed to the constructor. The default request timeout is **300 seconds** (suited for slow model generation); override it with `timeout`:

```php
$client = new Client('http://your-host:8000', [
    'timeout' => 120,           // default: 300
    'verify' => false,          // disable TLS verification for self-signed certs
    'headers' => ['X-Custom' => 'value'],
]);
```

A cookie jar is always enabled and managed by the SDK. The initial CSRF handshake uses a fixed 15-second timeout and is not affected by `timeout`.

## Reusing a Client

In long-running processes such as webman/Workerman, creating a new Client on every request repeats the CSRF handshake and creates a new cookie jar. Use a named shared Client instead:

```php
$client = Client::shared(
    'st-120',
    'http://your-host',
    [
        'timeout' => 300,
        'connect_timeout' => 10,
    ]
);
```

The first call creates the Client. Later calls with the same name reuse it:

```php
$client = Client::shared('st-120');
```

The default idle TTL is **1800 seconds (30 minutes)**. To override it, pass the fourth argument:

```php
$client = Client::shared(
    'st-user-1001',
    'http://your-host',
    ['timeout' => 300],
    900 // 15 minutes
);
```

Rules:

- TTL is checked lazily when `Client::shared()` is called. There is no background timer.
- Every SDK request through a shared Client refreshes its `last_used_at`.
- `0` disables automatic expiry for that shared entry.
- Reusing the same name with a different base URL or options throws an exception.
- Use `Client::forget('st-120')` to remove one entry, or `Client::clearShared()` to remove all entries.
- For multi-user instances, use one name per user, e.g. `st-user-1001`, to avoid sharing cookies and login state.

TTL expiry drops the local Client state and recreates the Client on the next `shared()` call. It does not call SillyTavern logout. Use `$client->logout()` explicitly when a user really logs out.

### Using `Client::singleAccount()` (single-account mode)

When the SillyTavern instance uses a single account (`default-user`) and many
business users share it, every caller in the process should use the **same**
Client instance. `singleAccount()` is a shortcut around `Client::shared()` that
uses a reserved pool name, so you do not have to choose an instance name yourself.

#### Method signature

```php
Client::singleAccount(
    string $baseUrl = '',
    array $options = [],
    ?int $idleTtl = null
): Client
```

| Parameter | Description |
|-----------|-------------|
| `$baseUrl` | SillyTavern base URL, **without `/api`**. Required on first creation; can be omitted once the instance exists. |
| `$options` | Guzzle options such as `timeout`, `connect_timeout`, `verify`, `headers`. Default `timeout` is **300 seconds**. |
| `$idleTtl` | Idle lifetime in seconds. Default `1800` (30 minutes). Use `0` to disable expiry; `null` means default/preserve. |

> The CSRF handshake always uses a fixed 15-second timeout and is not affected by `timeout`.

#### 1. First initialization (pass the base URL)

```php
<?php
require 'vendor/autoload.php';

use SillyTavern\SDK\Client;

// First call in the process: baseUrl is required.
$client = Client::singleAccount('http://your-host');
```

You can also set options and TTL at once:

```php
$client = Client::singleAccount(
    'http://your-host',
    [
        'timeout' => 300,
        'connect_timeout' => 10,
    ],
    1800
);
```

#### 2. Reuse anywhere else in the same process (no arguments)

In another controller, service, or callback under webman/Workerman, call it without arguments to get the exact same instance:

```php
use SillyTavern\SDK\Client;

$client = Client::singleAccount(); // same instance as above
```

- If the entry was lazily removed after TTL expiry, the next no-argument call recreates it with the previously stored `baseUrl/options`; you do not need to pass the address again.
- If `Client::forgetSingleAccount()` was called to drop the instance, you must pass `baseUrl` again.
- Passing a **different** `baseUrl` or `options` for an existing instance throws an exception; passing identical values only refreshes its activity time.

#### 3. Sending a message with `sendMessageAndSave()`

```php
$requestId = 'req_' . time() . '_' . bin2hex(random_bytes(6));

$result = $client->sendMessageAndSave(
    'seraphina.png',
    'u1001_main',          // unique file_name per business user
    'How was your day?',
    [
        'request_id' => $requestId,
        'chat_completion_source' => 'openai',
        'reverse_proxy' => 'http://your-ollama-host:11434/v1',
        'model' => 'your-model-name:latest',
        'max_tokens' => 1024,
    ],
    ['timeout' => 300]
);

echo $result['reply'];
```

`request_id` makes retries safe after a network interruption; always reuse the same value on retry.

#### 4. Dropping the instance

```php
Client::forgetSingleAccount(); // drop only the single-account instance
Client::clearShared();         // drop all shared instances, including this one
```

#### Notes

- **Do not call `login()`**: in single-account mode every caller stays as the same `default-user`.
- Isolation is entirely the caller's job: assign a unique `file_name` to each business user (e.g. `u1001_main`) and verify ownership in your own API layer. Sharing a Client does not separate conversations by itself.
- The internal reserved name is different from any `Client::shared('xxx', ...)` name, so `Client::shared('default', ...)` and `Client::singleAccount()` are not the same object.
- All shared-pool rules still apply: lazy TTL check, request refreshes `last_used_at`, `0` disables expiry, and changed configuration throws.

## Scope

This SDK covers ~180 convenience methods over ~80 core SillyTavern endpoints across the modules listed above. For endpoints not wrapped by a named method, use `get()`, `post()`, `delete()` or `requestRaw()` directly with the full `/api/...` path — the transport layer already handles CSRF and session state.

## Development

```bash
composer install
vendor/bin/phpunit      # when tests are added
php -l src/Client.php
```

## License

MIT. See [LICENSE](LICENSE).
