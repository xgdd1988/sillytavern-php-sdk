<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use SillyTavern\SDK\Client;
use SillyTavern\SDK\Exception\SillyTavernException;

// Point to your SillyTavern server (no /api suffix).
$client = new Client('http://192.168.1.120:8000', [
    'timeout' => 30,
]);

try {
    // For multi-user instances, log in first. Skip this for the default-user setup.
    // $client->login('handle', 'password');

    // Establish CSRF session (happens automatically on the first call too).
    $client->initialize();

    $me = $client->users()->me();
    echo "Current user: ", is_array($me) ? ($me['handle'] ?? '?') : '?', PHP_EOL;

    // List all characters.
    $characters = $client->characters()->all();
    echo "Characters: ", count(is_array($characters) ? $characters : []), PHP_EOL;

    // Get recent chats.
    $recent = $client->chats()->recent();
    echo "Recent chats: ", json_encode($recent, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR), PHP_EOL;

    // Send a chat completion request (adjust payload to your backend).
    /*
    $reply = $client->backend()->chatGenerate([
        'messages' => [['role' => 'user', 'content' => 'Hello!']],
        'chat_completion_source' => 'openai',
        'model' => 'gpt-4o-mini',
    ]);
    */
} catch (SillyTavernException $e) {
    echo 'Error: ', $e->getMessage(), PHP_EOL;
}
