<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Tests;

use PHPUnit\Framework\TestCase;
use SillyTavern\SDK\Client;
use SillyTavern\SDK\Resource\UsersResource;

class UsersResourceTest extends TestCase
{
    public function testCreateSendsRequiredNameField(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects($this->once())
            ->method('post')
            ->with(
                '/api/users/create',
                $this->callback(static function (array $body): bool {
                    return ($body['handle'] ?? null) === 'alice'
                        && ($body['name'] ?? null) === 'Alice'
                        && ($body['password'] ?? null) === 'secret123'
                        && ($body['admin'] ?? null) === false;
                })
            )
            ->willReturn(['handle' => 'alice']);

        $resource = new UsersResource($client);

        $this->assertSame(['handle' => 'alice'], $resource->create('alice', 'Alice', 'secret123'));
    }

    public function testCreateAllowsEmptyPasswordAndAdminFlag(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects($this->once())
            ->method('post')
            ->with(
                '/api/users/create',
                $this->callback(static function (array $body): bool {
                    return ($body['name'] ?? null) === 'Bob'
                        && ($body['password'] ?? null) === ''
                        && ($body['admin'] ?? null) === true;
                })
            )
            ->willReturn(['handle' => 'bob']);

        $resource = new UsersResource($client);
        $resource->create('bob', 'Bob', '', true);
    }

    public function testSlugifyUsesTextBodyKey(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects($this->once())
            ->method('post')
            ->with(
                '/api/users/slugify',
                $this->callback(static function (array $body): bool {
                    return ($body['text'] ?? null) === 'Hello World'
                        && !isset($body['name']);
                })
            )
            ->willReturn('hello-world');

        $resource = new UsersResource($client);

        $this->assertSame('hello-world', $resource->slugify('Hello World'));
    }
}
