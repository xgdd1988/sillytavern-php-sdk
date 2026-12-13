<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Tests;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use SillyTavern\SDK\Client;
use SillyTavern\SDK\Exception\ApiException;

class ClientTest extends TestCase
{
    protected function tearDown(): void
    {
        Client::clearShared();

        parent::tearDown();
    }

    public function testConstructorNormalizesBaseUrl(): void
    {
        $client = new Client('http://example.com:8000/');

        $reflection = new ReflectionClass($client);
        $property = $reflection->getProperty('baseUrl');

        $this->assertSame('http://example.com:8000', $property->getValue($client));
    }

    public function testDefaultTimeoutIs300Seconds(): void
    {
        $client = new Client('http://example.com:8000');
        $config = $this->httpConfig($client);

        $this->assertSame(300, $config['timeout']);
    }

    public function testOptionsOverrideDefaultTimeout(): void
    {
        $client = new Client('http://example.com:8000', ['timeout' => 45]);
        $config = $this->httpConfig($client);

        $this->assertSame(45, $config['timeout']);
    }

    public function testResourceAccessorsReturnExpectedTypes(): void
    {
        $client = new Client('http://example.com:8000');

        $this->assertInstanceOf(\SillyTavern\SDK\Resource\UsersResource::class, $client->users());
        $this->assertInstanceOf(\SillyTavern\SDK\Resource\CharactersResource::class, $client->characters());
        $this->assertInstanceOf(\SillyTavern\SDK\Resource\BackendResource::class, $client->backend());
        $this->assertInstanceOf(\SillyTavern\SDK\Resource\UtilityResource::class, $client->utility());
    }

    public function testResourcesAreCached(): void
    {
        $client = new Client('http://example.com:8000');

        $this->assertSame($client->users(), $client->users());
    }

    public function testSharedReturnsSameInstanceForSameName(): void
    {
        $first = Client::shared('st-120', 'http://192.168.1.120', ['timeout' => 300]);
        $second = Client::shared('st-120');

        $this->assertSame($first, $second);
    }

    public function testSharedUsesDifferentInstancesForDifferentNames(): void
    {
        $first = Client::shared('st-a', 'http://192.168.1.120');
        $second = Client::shared('st-b', 'http://192.168.1.120');

        $this->assertNotSame($first, $second);
    }

    public function testSharedDefaultAndCustomTtl(): void
    {
        Client::shared('default-ttl', 'http://192.168.1.120');
        Client::shared('custom-ttl', 'http://192.168.1.120', [], 60);

        $registry = $this->sharedRegistry();

        $this->assertSame(1800, $registry['default-ttl']['ttl']);
        $this->assertSame(60, $registry['custom-ttl']['ttl']);
    }

    public function testExpiredSharedClientIsRecreated(): void
    {
        $first = Client::shared('expired', 'http://192.168.1.120', [], 1);

        $registryRef = new ReflectionClass(Client::class);
        $property = $registryRef->getProperty('sharedClients');
        $registry = $property->getValue();

        $registry['expired']['last_used_at'] = microtime(true) - 10;
        $property->setValue(null, $registry);

        $second = Client::shared('expired');

        $this->assertNotSame($first, $second);
    }

    public function testForgetRemovesSharedClient(): void
    {
        $first = Client::shared('forget-me', 'http://192.168.1.120');

        Client::forget('forget-me');

        $second = Client::shared('forget-me', 'http://192.168.1.120');

        $this->assertNotSame($first, $second);
    }

    public function testSingleAccountReturnsSameInstance(): void
    {
        $first = Client::singleAccount('http://192.168.1.120', ['timeout' => 300]);
        $second = Client::singleAccount();

        $this->assertSame($first, $second);
    }

    public function testSingleAccountIsolatedFromNamedSharedClient(): void
    {
        $single = Client::singleAccount('http://192.168.1.120');
        $named = Client::shared('default', 'http://192.168.1.120');

        $this->assertNotSame($single, $named);
    }

    public function testSingleAccountUsesDefaultAndCustomTtl(): void
    {
        Client::singleAccount('http://192.168.1.120');

        $registry = $this->sharedRegistry();
        $this->assertSame(1800, $registry['__single_account__']['ttl']);

        Client::forgetSingleAccount();
        Client::singleAccount('http://192.168.1.120', [], 900);

        $registry = $this->sharedRegistry();
        $this->assertSame(900, $registry['__single_account__']['ttl']);
    }

    public function testForgetSingleAccountAllowsRecreation(): void
    {
        $first = Client::singleAccount('http://192.168.1.120');

        Client::forgetSingleAccount();

        $second = Client::singleAccount('http://192.168.1.120');

        $this->assertNotSame($first, $second);
    }

    public function testSingleAccountRejectsChangedConfig(): void
    {
        Client::singleAccount('http://192.168.1.120');

        $this->expectException(\SillyTavern\SDK\Exception\SillyTavernException::class);

        Client::singleAccount('http://192.168.1.121');
    }

    public function testStructuredErrorObjectIsReadableWithoutWarning(): void
    {
        $mock = new MockHandler([
            new Response(200, [], '{"token":"test-token"}'),
            new Response(400, [], '{"error":{"message":"Model not found","code":"model_not_found"}}'),
        ]);
        $client = new Client('http://example.com:8000', ['handler' => HandlerStack::create($mock)]);

        $warnings = [];
        set_error_handler(static function (int $severity, string $message) use (&$warnings): bool {
            if ($severity === E_WARNING || $severity === E_NOTICE) {
                $warnings[] = $message;
            }

            return true;
        });

        try {
            $client->post('/api/backends/chat-completions/generate', ['model' => 'bad-model']);
            $this->fail('Expected ApiException was not thrown.');
        } catch (ApiException $e) {
            $this->assertSame(400, $e->statusCode);
            $this->assertStringContainsString('Model not found', $e->getMessage());
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $warnings, 'Structured API errors must not emit PHP warnings.');
    }

    public function testScalarErrorStringIsPreserved(): void
    {
        $mock = new MockHandler([
            new Response(200, [], '{"token":"test-token"}'),
            new Response(403, [], '{"error":"Forbidden"}'),
        ]);
        $client = new Client('http://example.com:8000', ['handler' => HandlerStack::create($mock)]);

        try {
            $client->post('/api/test');
            $this->fail('Expected ApiException was not thrown.');
        } catch (ApiException $e) {
            $this->assertSame('Forbidden', $e->getMessage());
        }
    }

    public function testStructuredErrorWithScalarMessageIsReadable(): void
    {
        $mock = new MockHandler([
            new Response(200, [], '{"token":"test-token"}'),
            new Response(500, [], '{"error":{"message":"Upstream failure","detail":{"code":42}}}'),
        ]);
        $client = new Client('http://example.com:8000', ['handler' => HandlerStack::create($mock)]);

        try {
            $client->post('/api/test');
            $this->fail('Expected ApiException was not thrown.');
        } catch (ApiException $e) {
            $this->assertStringContainsString('Upstream failure', $e->getMessage());
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function httpConfig(Client $client): array
    {
        $reflection = new ReflectionClass($client);
        $property = $reflection->getProperty('http');
        $http = $property->getValue($client);

        /** @var array<string, mixed> $config */
        $config = $http->getConfig();

        return $config;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function sharedRegistry(): array
    {
        $reflection = new ReflectionClass(Client::class);
        $property = $reflection->getProperty('sharedClients');

        /** @var array<string, array<string, mixed>> $value */
        $value = $property->getValue();

        return $value;
    }
}
