<?php

declare(strict_types=1);

namespace FakeRerp\Tests;

use FakeRerp\Erp\Holded\HoldedClient;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class HoldedClientTest extends TestCase
{
    public function test_create_contact_sends_bearer_auth_and_json_body(): void
    {
        $history = [];
        $mock = new MockHandler([
            new Response(200, [], json_encode(['id' => 'ct_123'])),
        ]);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));

        $client = $this->clientWithHandlerStack($stack, 'test-key');

        $response = $client->createContact(['name' => 'Test SL', 'type' => 'client']);

        self::assertSame('ct_123', $response['id']);
        self::assertCount(1, $history);

        $request = $history[0]['request'];
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/api/v2/contacts', $request->getUri()->getPath());
        self::assertSame('Bearer test-key', $request->getHeaderLine('Authorization'));

        $body = json_decode((string) $request->getBody(), true);
        self::assertSame('Test SL', $body['name']);
    }

    public function test_create_document_maps_doc_type_to_resource(): void
    {
        $history = [];
        $mock = new MockHandler([
            new Response(200, [], json_encode(['id' => 'doc_1'])),
            new Response(200, [], json_encode(['id' => 'doc_2'])),
        ]);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));

        $client = $this->clientWithHandlerStack($stack, 'test-key');

        $client->createDocument('estimate', ['contactId' => 'ct_1']);
        $client->createDocument('invoice', ['contactId' => 'ct_1']);

        self::assertSame('/api/v2/estimates', $history[0]['request']->getUri()->getPath());
        self::assertSame('/api/v2/invoices', $history[1]['request']->getUri()->getPath());
    }

    private function clientWithHandlerStack(HandlerStack $stack, string $apiKey): HoldedClient
    {
        $client = new HoldedClient($apiKey, 'https://api.holded.com/api/v2/');

        $reflection = new \ReflectionClass($client);
        $property = $reflection->getProperty('http');
        $property->setAccessible(true);
        $property->setValue($client, new Client(['handler' => $stack, 'base_uri' => 'https://api.holded.com/api/v2/']));

        return $client;
    }
}
