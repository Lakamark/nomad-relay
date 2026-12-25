<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Fixtures\Testing;

use NomadRelay\Attribute\Routing\Route;
use NomadRelay\Modules\AbstractHttpModule;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides a minimal HTTP module for application testing.
 *
 * This fixture is intentionally independent of Toolkit generators.
 */
final class GreetingModule extends AbstractHttpModule
{
    /**
     * Returns a greeting through the HTTP pipeline.
     */
    #[Route('greeting.index', '/api/greeting', ['GET'])]
    public function index(Request $request): JsonResponse
    {
        return new JsonResponse([
            'message' => 'Hello NomadRelay!',
        ]);
    }

    /**
     * Returns selected request headers for HTTP integration tests.
     */
    #[Route('greeting.headers', '/api/greeting/headers', ['GET'])]
    public function headers(Request $request): JsonResponse
    {
        return new JsonResponse([
            'client' => $request->headers->get('X-Client-Name'),
            'language' => $request->headers->get('Accept-Language'),
        ]);
    }

    /**
     * Returns all values associated with a custom request header.
     */
    #[Route('greeting.features', '/api/greeting/features', ['GET'])]
    public function features(Request $request): JsonResponse
    {
        return new JsonResponse([
            'features' => $request->headers->all('X-Features'),
        ]);
    }

    /**
     * Returns the raw request body and its content type.
     */
    #[Route('greeting.echo', '/api/greeting/echo', ['POST'])]
    public function echoBody(Request $request): JsonResponse
    {
        return new JsonResponse([
            'content' => $request->getContent(),
            'type' => $request->headers->get('Content-Type'),
        ]);
    }

    /**
     * Returns the decoded JSON payload and selected request headers.
     */
    #[Route(
        'greeting.json',
        '/api/greeting/json',
        ['POST', 'PUT', 'PATCH', 'DELETE'],
    )]
    public function json(Request $request): JsonResponse
    {
        return new JsonResponse([
            'method' => $request->getMethod(),
            'data' => $request->toArray(),
            'contentType' => $request->headers->get('Content-Type'),
            'accept' => $request->headers->get('Accept'),
            'client' => $request->headers->get('X-Client-Name'),
        ]);
    }

    /**
     * Returns the HTTP method, decoded JSON payload
     * and selected request headers.
     */
    #[Route(
        'greeting.methods',
        '/api/greeting/methods',
        ['POST', 'PUT', 'PATCH', 'DELETE'],
    )]
    public function methods(Request $request): JsonResponse
    {
        return new JsonResponse([
            'method' => $request->getMethod(),
            'content' => $request->getContent(),
            'client' => $request->headers->get('X-Client-Name'),
        ]);
    }

    /**
     * Returns all query parameters received by the HTTP handler.
     */
    #[Route('greeting.query', '/api/greeting/query', ['GET'])]
    public function query(Request $request): JsonResponse
    {
        return new JsonResponse([
            'query' => $request->query->all(),
        ]);
    }

    /**
     * Returns the HTTP method, query parameters and raw request
     * content for request composition tests.
     */
    #[Route(
        'greeting.composition',
        '/api/greeting/composition',
        ['POST', 'PUT', 'PATCH', 'DELETE'],
    )]
    public function composition(Request $request): JsonResponse
    {
        return new JsonResponse([
            'method' => $request->getMethod(),
            'query' => $request->query->all(),
            'content' => $request->getContent(),
        ]);
    }
}
