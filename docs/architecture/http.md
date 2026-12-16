# HTTP middleware and errors

The host supplies a PSR-7 server request to `Application::handle()` and
emits the returned PSR-7 response. The [application factory](application.md)
builds the default PSR-15 pipeline. Symfony HttpFoundation types appear
inside route handlers.

## Add middleware

In the [greeting application](../getting-started.md), add the following
imports to `bin/http.php` and replace its application creation block.
Keep the existing container, registry and request code.

```php
use NomadRelay\Http\Middleware\MiddlewareDefinition;
use NomadRelay\Http\Middleware\MiddlewareOrigin;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

$marker = new class implements MiddlewareInterface {
    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        $response = $handler->handle($request);

        return $response->withHeader('X-Dashboard', 'greeting');
    }
};

$application = $container->get(ApplicationFactory::class)->create(
    registry: $registry,
    middlewares: [
        new MiddlewareDefinition(
            id: 'app.marker',
            middleware: $marker,
            origin: MiddlewareOrigin::Community,
        ),
    ],
);
```

After `handle()`, check that `$response->getHeaderLine('X-Dashboard')`
equals `greeting`. PSR-7 messages are immutable. Return the message produced
by `withHeader()`.

Supply a sequential list of community definitions. Use unique `vendor.name`
IDs with lowercase letters, digits and hyphens. Each segment starts with a
letter. Core reserves `nomadrelay.` for built-ins. Invalid IDs, origin
mismatches, duplicate IDs and malformed lists raise
`InvalidMiddlewareDefinitionException` before request processing.

## Follow the request

| Order | Stage | Effect |
| --- | --- | --- |
| 1 | `nomadrelay.error-outer` | Handles exceptions escaping request ID processing and the inner boundary |
| 2 | `nomadrelay.request-id` | Adds the `request_id` attribute and sets `X-Request-Id` on the returning response |
| 3 | `nomadrelay.error-inner` | Converts unexpected downstream failures into a generic response with logging |
| 4 | `nomadrelay.kernel-boot` | Boots the kernel if needed |
| 5 | Application middleware | Runs in the order supplied by the host |
| 6 | `RouterRequestHandler` | Converts to HttpFoundation, dispatches the route and converts the response back |

Middleware can return early or delegate once. Responses unwind through
the middleware in reverse order. Returning early skips later middleware
and routing. The kernel has already booted by this point.

Each invocation gets its own single-use downstream handler. A second
attempt throws `MiddlewareDelegationException` even when the first attempt
threw. This is a Core policy. Middleware runs with the privileges of the
application process.

## Trace a failing request

```mermaid
sequenceDiagram
    participant ID as Request ID middleware
    participant Boundary as Inner error middleware
    participant App as Downstream handler
    participant Log as PSR-3 logger
    ID->>Boundary: Request with request_id
    Boundary->>App: Delegate once
    alt Handler returns a response
        App-->>Boundary: Response
    else Handler throws
        App-->>Boundary: Throwable
        Boundary->>Log: Report exception and request_id
        Boundary->>Boundary: Create generic HTTP 500
    end
    Boundary-->>ID: Response
    ID->>ID: Add X-Request-Id to the response
```

Read `$request->getAttribute('request_id')` in PSR-15 middleware. The
standard ID is generated from 16 random bytes encoded as 32 hexadecimal
characters. Use the response header to find the corresponding log entry.

An unexpected throwable normally yields HTTP 500, content type
`application/json` and `{"error":"Internal server error"}`. The logger
receives the throwable under `exception` and the ID under `request_id`
when available. The [default logger](container.md) discards messages.
Logger failures are caught so error response creation can continue.

A failure in ID generation can produce a response without a correlation
header. A repeatedly failing response factory can prevent recovery.
Errors during container construction or application assembly occur outside
these boundaries. A normal [404 or 405](routing.md) is a routing response.

## Lower-level composition

`HttpPipeline` takes a terminal handler and a list of PSR-15 middleware
instances. It validates the collection and rejects invalid entries with
`InvalidMiddlewareException`. The standard factory converts its definitions
to instances before building the pipeline. A custom pipeline must supply
the initialization, correlation and error handling it relies on.

[Application lifecycle](application.md) · [Logger test](../../scripts/lab/bin/test-logger.php)
