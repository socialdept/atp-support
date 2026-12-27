<?php

namespace SocialDept\AtpSupport\Resolvers;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;
use SocialDept\AtpSupport\Concerns\HasConfig;
use SocialDept\AtpSupport\Concerns\ParsesDid;
use SocialDept\AtpSupport\Contracts\DidResolver;
use SocialDept\AtpSupport\Data\DidDocument;
use SocialDept\AtpSupport\Exceptions\DidResolutionException;

class PlcDidResolver implements DidResolver
{
    use HasConfig;
    use ParsesDid;

    protected Client $client;

    protected string $plcDirectory;

    protected ?string $fallbackDirectory;

    /**
     * Create a new PLC DID resolver instance.
     *
     * @param  string  $plcDirectory  The PLC directory URL
     * @param  int|null  $timeout  Seconds for the whole request
     * @param  float|null  $connectTimeout  Seconds to connect
     * @param  string|null  $fallbackDirectory  Directory asked when the first one does not know the DID
     */
    public function __construct(?string $plcDirectory = null, ?int $timeout = null, ?float $connectTimeout = null, ?string $fallbackDirectory = null)
    {
        $this->plcDirectory = $plcDirectory ?? $this->getConfig('atp-support.plc_directory', 'https://plc.directory');
        $this->fallbackDirectory = $fallbackDirectory ?? $this->getConfig('atp-support.plc_fallback_directory', null);
        $this->client = new Client([
            ...$this->timeouts($timeout, $connectTimeout),
            'headers' => [
                'Accept' => 'application/json',
                'User-Agent' => 'Beacon/1.0',
            ],
        ]);
    }

    /**
     * Resolve a DID:PLC to a DID Document.
     *
     * @param  string  $did  The DID to resolve (e.g., "did:plc:abc123")
     */
    public function resolve(string $did): DidDocument
    {
        if (! $this->supports($this->extractMethod($did))) {
            throw DidResolutionException::unsupportedMethod($this->extractMethod($did));
        }

        try {
            return $this->fetch($this->plcDirectory, $did);
        } catch (ClientException $e) {
            if ($e->getResponse()->getStatusCode() !== 404 || ! $this->fallbackDirectory) {
                throw DidResolutionException::resolutionFailed($did, $e->getMessage());
            }
        } catch (GuzzleException $e) {
            throw DidResolutionException::resolutionFailed($did, $e->getMessage());
        }

        try {
            return $this->fetch($this->fallbackDirectory, $did);
        } catch (GuzzleException $e) {
            throw DidResolutionException::resolutionFailed($did, $e->getMessage());
        }
    }

    /**
     * Fetch a DID document from one directory.
     *
     * @throws GuzzleException
     */
    protected function fetch(string $directory, string $did): DidDocument
    {
        $response = $this->client->get("{$directory}/{$did}");
        $data = json_decode($response->getBody()->getContents(), true);

        if (! is_array($data)) {
            throw DidResolutionException::resolutionFailed($did, 'Invalid response format');
        }

        return DidDocument::fromArray($data);
    }

    /**
     * Check if this resolver supports the given DID method.
     *
     * @param  string  $method  The DID method (e.g., "plc")
     */
    public function supports(string $method): bool
    {
        return $method === 'plc';
    }
}
