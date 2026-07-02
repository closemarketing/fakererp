<?php

declare(strict_types=1);

namespace FakeRerp\Erp\Holded;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use RuntimeException;

/**
 * Thin wrapper around Holded's REST API (v2).
 *
 * v2 exposes flat, per-resource endpoints (e.g. `/contacts`, `/invoices`,
 * `/estimates`) under a single base URL and authenticates with a Bearer
 * token, as opposed to the legacy v1 modules (`invoicing/v1`, `crm/v1`, ...)
 * which used a custom `key` header. Both the base URL and the auth header
 * are configurable via .env in case Holded adjusts the contract for your
 * account — see docs/holded/api-v2.md.
 */
final class HoldedClient
{
    private Client $http;

    public function __construct(
        private readonly string $apiKey,
        string $baseUrl = 'https://api.holded.com/api/v2/',
        private readonly string $authHeader = 'Authorization',
        private readonly string $authScheme = 'Bearer',
    ) {
        if ($this->apiKey === '') {
            throw new RuntimeException('A Holded API key is required to talk to the API.');
        }

        $this->http = new Client([
            'base_uri' => rtrim($baseUrl, '/') . '/',
            'timeout' => 30,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listContacts(int $limit = 50): array
    {
        $response = $this->request('GET', 'contacts', [
            'query' => ['limit' => $limit],
        ]);

        return is_array($response) ? $response : [];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createContact(array $payload): array
    {
        return $this->request('POST', 'contacts', ['json' => $payload]);
    }

    /**
     * Creates a document of the given type (`estimate` or `invoice`).
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createDocument(string $docType, array $payload): array
    {
        return $this->request('POST', $this->documentResource($docType), ['json' => $payload]);
    }

    private function documentResource(string $docType): string
    {
        return match ($docType) {
            'estimate' => 'estimates',
            'invoice' => 'invoices',
            default => throw new RuntimeException("Unsupported document type [{$docType}]."),
        };
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    private function request(string $method, string $uri, array $options = []): array
    {
        $options['headers'] = array_merge($options['headers'] ?? [], [
            $this->authHeader => trim($this->authScheme . ' ' . $this->apiKey),
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ]);

        try {
            $response = $this->http->request($method, $uri, $options);
        } catch (RequestException $e) {
            $body = $e->getResponse() !== null ? (string) $e->getResponse()->getBody() : $e->getMessage();

            throw new RuntimeException(sprintf(
                'Holded API request failed [%s %s]: %s',
                $method,
                $uri,
                $body,
            ), previous: $e);
        } catch (GuzzleException $e) {
            throw new RuntimeException(sprintf('Holded API request failed [%s %s]: %s', $method, $uri, $e->getMessage()), previous: $e);
        }

        $decoded = json_decode((string) $response->getBody(), true);

        return is_array($decoded) ? $decoded : [];
    }
}
