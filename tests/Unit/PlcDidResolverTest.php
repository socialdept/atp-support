<?php

namespace SocialDept\AtpSupport\Tests\Unit;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use SocialDept\AtpSupport\Exceptions\DidResolutionException;
use SocialDept\AtpSupport\Resolvers\PlcDidResolver;

class PlcDidResolverTest extends TestCase
{
    public function test_it_supports_plc_method(): void
    {
        $resolver = new PlcDidResolver();

        $this->assertTrue($resolver->supports('plc'));
        $this->assertFalse($resolver->supports('web'));
        $this->assertFalse($resolver->supports('unknown'));
    }

    public function test_it_throws_exception_for_invalid_did_format(): void
    {
        $this->expectException(DidResolutionException::class);
        $this->expectExceptionMessage('Invalid DID format');

        $resolver = new PlcDidResolver();
        $resolver->resolve('invalid-did');
    }

    public function test_it_throws_exception_for_incomplete_did(): void
    {
        $this->expectException(DidResolutionException::class);
        $this->expectExceptionMessage('Invalid DID format');

        $resolver = new PlcDidResolver();
        $resolver->resolve('did:plc');
    }

    public function test_it_throws_exception_for_unsupported_method(): void
    {
        $this->expectException(DidResolutionException::class);
        $this->expectExceptionMessage('Unsupported DID method: web');

        $resolver = new PlcDidResolver();
        $resolver->resolve('did:web:example.com');
    }

    /**
     * An app pointed at a local test network still meets identities from the
     * main network, which the local directory answers 404 for.
     */
    public function test_it_asks_the_fallback_directory_when_the_first_does_not_know_the_did(): void
    {
        $history = [];
        $resolver = $this->resolverWith([
            new Response(404, [], '{"message":"DID not registered"}'),
            new Response(200, [], json_encode($this->document())),
        ], $history, 'https://plc.directory');

        $document = $resolver->resolve('did:plc:abc123');

        $this->assertSame('did:plc:abc123', $document->id);
        $this->assertSame('http://localhost:7200/did:plc:abc123', (string) $history[0]['request']->getUri());
        $this->assertSame('https://plc.directory/did:plc:abc123', (string) $history[1]['request']->getUri());
    }

    public function test_it_does_not_fall_back_when_the_first_directory_fails_another_way(): void
    {
        $history = [];
        $resolver = $this->resolverWith([new Response(500)], $history, 'https://plc.directory');

        try {
            $resolver->resolve('did:plc:abc123');
            $this->fail('Expected a resolution failure.');
        } catch (DidResolutionException) {
            $this->assertCount(1, $history);
        }
    }

    public function test_it_does_not_fall_back_without_a_fallback_directory(): void
    {
        $history = [];
        $resolver = $this->resolverWith([new Response(404)], $history, null);

        $this->expectException(DidResolutionException::class);

        $resolver->resolve('did:plc:abc123');
    }

    /**
     * @param  array<int, Response>  $responses
     * @param  array<int, array<string, mixed>>  $history
     */
    private function resolverWith(array $responses, array &$history, ?string $fallback): PlcDidResolver
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($history));

        $resolver = new PlcDidResolver('http://localhost:7200', null, null, $fallback);
        (new ReflectionProperty(PlcDidResolver::class, 'client'))->setValue($resolver, new Client(['handler' => $stack]));

        return $resolver;
    }

    /**
     * @return array<string, mixed>
     */
    private function document(): array
    {
        return [
            'id' => 'did:plc:abc123',
            'alsoKnownAs' => ['at://alice.test'],
            'verificationMethod' => [],
            'service' => [],
        ];
    }
}
