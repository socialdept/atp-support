<?php

return [

    /*
    |--------------------------------------------------------------------------
    | PLC Directory URL
    |--------------------------------------------------------------------------
    |
    | The URL of the PLC (Public Ledger of Credentials) directory used for
    | resolving DID:PLC identifiers. The default is the official AT Protocol
    | PLC directory.
    |
    */

    'plc_directory' => env('ATP_PLC_DIRECTORY', 'https://plc.directory'),

    /*
    |--------------------------------------------------------------------------
    | PLC Fallback Directory
    |--------------------------------------------------------------------------
    |
    | A second PLC directory, asked only when the first answers that it does
    | not know the DID. Useful when `plc_directory` points at a local test
    | network but identities from the main network still need resolving.
    |
    */

    'plc_fallback_directory' => env('ATP_PLC_FALLBACK_DIRECTORY'),

    /*
    |--------------------------------------------------------------------------
    | PDS Endpoint
    |--------------------------------------------------------------------------
    |
    | The Personal Data Server endpoint used for handle resolution. This is
    | used when resolving handles to DIDs via the AT Protocol API.
    |
    */

    'pds_endpoint' => env('ATP_PDS_ENDPOINT', 'https://bsky.social'),

    /*
    |--------------------------------------------------------------------------
    | Public API Endpoint
    |--------------------------------------------------------------------------
    |
    | The public AT Protocol API endpoint used for unauthenticated read
    | operations. This is Bluesky's public AppView API.
    |
    */

    'public_api' => env('ATP_PUBLIC_API', 'https://public.api.bsky.app'),

    /*
    |--------------------------------------------------------------------------
    | Request Timeout
    |--------------------------------------------------------------------------
    |
    | Seconds for a whole HTTP request to an external service when resolving
    | DIDs and handles, and seconds to establish its connection. Resolution
    | often runs while a user waits (verifying a service auth token, starting
    | a login), so an unreachable host should fail fast.
    |
    */

    'timeout' => env('ATP_RESOLVER_TIMEOUT', 5),

    'connect_timeout' => env('ATP_RESOLVER_CONNECT_TIMEOUT', 2),

    /*
    |--------------------------------------------------------------------------
    | Microcosm Services
    |--------------------------------------------------------------------------
    |
    | Configuration for Microcosm.blue protocol-level content discovery APIs.
    | Constellation provides backlink indexing, and Slingshot provides fast
    | record caching and identity resolution.
    |
    */

    'microcosm' => [

        'constellation' => [
            'url' => env('ATP_CONSTELLATION_URL', 'https://constellation.microcosm.blue'),
            'timeout' => env('ATP_CONSTELLATION_TIMEOUT', 10),
        ],

        'slingshot' => [
            'url' => env('ATP_SLINGSHOT_URL', 'https://slingshot.microcosm.blue'),
            'timeout' => env('ATP_SLINGSHOT_TIMEOUT', 5),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Handle Resolution
    |--------------------------------------------------------------------------
    |
    | Configure the methods and order used when resolving handles to DIDs.
    | Available methods: 'dns', 'well-known', 'xrpc'
    |
    | DNS TXT queries _atproto.{handle} for a did= record.
    | HTTP .well-known fetches https://{handle}/.well-known/atproto-did.
    | XRPC calls com.atproto.identity.resolveHandle on the PDS endpoint.
    |
    */

    'handle_resolution' => [

        // Ordered list of methods to try when resolving a handle to a DID.
        'methods' => ['dns', 'well-known', 'xrpc'],

    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    |
    | Configure caching behavior for resolved DIDs and handles.
    | TTL values are in seconds.
    |
    */

    'cache' => [

        // Enable or disable caching globally
        'enabled' => env('ATP_RESOLVER_CACHE_ENABLED', true),

        // Cache TTL for DID documents (1 hour default)
        'did_ttl' => env('ATP_RESOLVER_CACHE_DID_TTL', 3600),

        // Cache TTL for handle resolutions (1 hour default)
        'handle_ttl' => env('ATP_RESOLVER_CACHE_HANDLE_TTL', 3600),

        // Cache TTL for PDS endpoints (1 hour default)
        'pds_ttl' => env('ATP_RESOLVER_CACHE_PDS_TTL', 3600),

    ],

];
