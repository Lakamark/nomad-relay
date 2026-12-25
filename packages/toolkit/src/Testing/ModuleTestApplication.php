<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Testing;

use InvalidArgumentException;
use JsonException;
use NomadRelay\Application\Application;
use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use RuntimeException;

/**
 * Provides an isolated application for testing community modules.
 *
 * Uses the Core application factory, dependency injection container
 * and HTTP pipeline without requiring an external HTTP server.
 *
 * This class is independent of testing frameworks and generators.
 */
final readonly class ModuleTestApplication
{
    /**
     * Creates a test application using the assembled Core services.
     */
    private function __construct(
        private Application $application,
        private ServerRequestFactoryInterface $requestFactory,
        private StreamFactoryInterface $streamFactory,
    ) {
    }

    /**
     * Creates an isolated application with enabled community modules.
     *
     * Modules are registered and enabled in the supplied order.
     * Each application receives its own dependency injection container.
     *
     * Custom service definitions are forwarded to the Core container
     * factory and may override existing service definitions.
     *
     * @param array<string, class-string<ModuleInterface>> $modules
     *        Module classes indexed by their identifiers.
     * @param array<string, mixed> $services
     *        Application-specific service definitions and overrides.
     *
     * @throws RuntimeException If a required Core service is invalid.
     */
    public static function create(
        array $modules,
        array $services = [],
    ): self {
        $container = new ContainerFactory()->create($services);

        $registry = new ModuleRegistry();

        foreach ($modules as $id => $moduleClass) {
            $registry->register(
                new ModuleDefinition(
                    id: $id,
                    moduleClass: $moduleClass,
                    origin: ModuleOrigin::Community,
                ),
            );

            $registry->enable($id);
        }

        $factory = $container->get(ApplicationFactory::class);

        if (!$factory instanceof ApplicationFactory) {
            throw new RuntimeException(
                'The application factory could not be resolved.',
            );
        }

        $requestFactory = $container->get(
            ServerRequestFactoryInterface::class,
        );

        if (!$requestFactory instanceof ServerRequestFactoryInterface) {
            throw new RuntimeException(
                'The server request factory could not be resolved.',
            );
        }

        $streamFactory = $container->get(
            StreamFactoryInterface::class,
        );

        if (!$streamFactory instanceof StreamFactoryInterface) {
            throw new RuntimeException(
                'The stream factory could not be resolved.',
            );
        }

        return new self(
            application: $factory->create($registry),
            requestFactory: $requestFactory,
            streamFactory: $streamFactory,
        );
    }

    /**
     * Sends an HTTP request through the application pipeline.
     *
     * Creates a PSR-7 server request using the configured
     * PSR-17 factories and applies custom headers and content.
     *
     * @param string $method HTTP request method.
     * @param string $uri Target request URI.
     * @param array<string, string|list<string>> $headers
     *        Request headers indexed by their names.
     * @param string|null $body Optional raw request content.
     * @param array<string, mixed> $query Additional query parameters.
     *
     * @return ResponseInterface The application response.
     *
     * @throws InvalidArgumentException If a header name
     *         or value is invalid.
     */
    public function request(
        string $method,
        string $uri,
        array $headers = [],
        ?string $body = null,
        array $query = [],
    ): ResponseInterface {
        $request = $this->requestFactory->createServerRequest(
            $method,
            $uri,
        );

        $request = $this->applyQueryParameters($request, $query);

        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        if ($body !== null) {
            $request = $request->withBody(
                $this->streamFactory->createStream($body),
            );
        }

        return $this->application->handle($request);
    }

    /**
     * Sends a JSON request through the application pipeline.
     *
     * Encodes the supplied data and provides default JSON
     * content negotiation headers.
     *
     * Explicitly supplied headers override the default values.
     *
     * @param string $method HTTP request method.
     * @param string $uri Target request URI.
     * @param mixed $data JSON-serializable request payload.
     * @param array<string, string|list<string>> $headers
     *        Additional request headers indexed by their names.
     * @param array<string, mixed> $query Additional query parameters.
     *
     * @return ResponseInterface The application response.
     *
     * @throws JsonException If the payload cannot be encoded.
     * @throws \InvalidArgumentException If a header name
     *         or value is invalid.
     */
    public function requestJson(
        string $method,
        string $uri,
        mixed $data,
        array $headers = [],
        array $query = [],
    ): ResponseInterface {
        $body = json_encode($data, JSON_THROW_ON_ERROR);

        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            ...$headers,
        ];

        return $this->request(
            method: $method,
            uri: $uri,
            headers: $headers,
            body: $body,
            query: $query,
        );
    }

    /**
     * Sends an HTTP GET request through the application pipeline.
     *
     * @param string $uri Target request URI.
     * @param array<string, string|list<string>> $headers Request headers.
     * @param array<string, mixed> $query Additional query parameters.
     *
     * @return ResponseInterface The application response.
     */
    public function get(
        string $uri,
        array $headers = [],
        array $query = [],
    ): ResponseInterface {
        return $this->request(
            method: 'GET',
            uri: $uri,
            headers: $headers,
            query: $query,
        );
    }

    /**
     * Sends an HTTP POST request through the application pipeline.
     *
     * @param string $uri Target request URI.
     * @param array<string, string|list<string>> $headers Request headers.
     * @param string|null $body Optional raw request content.
     * @param array<string, mixed> $query Additional query parameters.
     */
    public function post(
        string $uri,
        array $headers = [],
        ?string $body = null,
        array $query = [],
    ): ResponseInterface {
        return $this->request('POST', $uri, $headers, $body, $query);
    }

    /**
     * Sends an HTTP PUT request through the application pipeline.
     *
     * @param string $uri Target request URI.
     * @param array<string, string|list<string>> $headers Request headers.
     * @param string|null $body Optional raw request content.
     * @param array<string, mixed> $query Additional query parameters.
     */
    public function put(
        string $uri,
        array $headers = [],
        ?string $body = null,
        array $query = [],
    ): ResponseInterface {
        return $this->request('PUT', $uri, $headers, $body, $query);
    }

    /**
     * Sends an HTTP PATCH request through the application pipeline.
     *
     * @param string $uri Target request URI.
     * @param array<string, string|list<string>> $headers Request headers.
     * @param string|null $body Optional raw request content.
     * @param array<string, mixed> $query Additional query parameters.
     */
    public function patch(
        string $uri,
        array $headers = [],
        ?string $body = null,
        array $query = [],
    ): ResponseInterface {
        return $this->request('PATCH', $uri, $headers, $body, $query);
    }

    /**
     * Sends an HTTP DELETE request through the application pipeline.
     *
     * @param string $uri Target request URI.
     * @param array<string, string|list<string>> $headers Request headers.
     * @param string|null $body Optional raw request content.
     * @param array<string, mixed> $query Additional query parameters.
     */
    public function delete(
        string $uri,
        array $headers = [],
        ?string $body = null,
        array $query = [],
    ): ResponseInterface {
        return $this->request('DELETE', $uri, $headers, $body, $query);
    }

    /**
     * Sends an HTTP POST request with a JSON payload.
     *
     * @param string $uri Target request URI.
     * @param mixed $data JSON-serializable request payload.
     * @param array<string, string|list<string>> $headers Request headers.
     * @param array<string, mixed> $query Additional query parameters.
     *
     * @throws JsonException If the payload cannot be encoded.
     */
    public function postJson(
        string $uri,
        mixed $data,
        array $headers = [],
        array $query = [],
    ): ResponseInterface {
        return $this->requestJson('POST', $uri, $data, $headers, $query);
    }

    /**
     * Sends an HTTP PUT request with a JSON payload.
     *
     * @param string $uri Target request URI.
     * @param mixed $data JSON-serializable request payload.
     * @param array<string, string|list<string>> $headers Request headers.
     * @param array<string, mixed> $query Additional query parameters.
     *
     * @throws JsonException If the payload cannot be encoded.
     */
    public function putJson(
        string $uri,
        mixed $data,
        array $headers = [],
        array $query = [],
    ): ResponseInterface {
        return $this->requestJson('PUT', $uri, $data, $headers, $query);
    }

    /**
     * Sends an HTTP PATCH request with a JSON payload.
     *
     * @param string $uri Target request URI.
     * @param mixed $data JSON-serializable request payload.
     * @param array<string, string|list<string>> $headers Request headers.
     * @param array<string, mixed> $query Additional query parameters.
     *
     * @throws JsonException If the payload cannot be encoded.
     */
    public function patchJson(
        string $uri,
        mixed $data,
        array $headers = [],
        array $query = [],
    ): ResponseInterface {
        return $this->requestJson('PATCH', $uri, $data, $headers, $query);
    }

    /**
     * Sends an HTTP DELETE request with a JSON payload.
     *
     * @param string $uri Target request URI.
     * @param mixed $data JSON-serializable request payload.
     * @param array<string, string|list<string>> $headers Request headers.
     * @param array<string, mixed> $query Additional query parameters.
     *
     * @throws JsonException If the payload cannot be encoded.
     */
    public function deleteJson(
        string $uri,
        mixed $data,
        array $headers = [],
        array $query = [],
    ): ResponseInterface {
        return $this->requestJson('DELETE', $uri, $data, $headers, $query);
    }

    /**
     * Applies query parameters to the request URI and PSR-7 request.
     *
     * Explicit parameters replace existing parameters with
     * the same top-level key.
     *
     * Query values are normalized through URL encoding to
     * reproduce standard PHP query string parsing.
     *
     * @param ServerRequestInterface $request Original server request.
     * @param array<string, mixed> $query Additional query parameters.
     *
     * @return ServerRequestInterface The updated server request.
     */
    private function applyQueryParameters(
        ServerRequestInterface $request,
        array $query,
    ): ServerRequestInterface {
        if ($query === []) {
            return $request;
        }

        $uri = $request->getUri();

        parse_str($uri->getQuery(), $existing);

        $parameters = array_replace($existing, $query);

        $queryString = http_build_query(
            $parameters,
            '',
            '&',
            PHP_QUERY_RFC3986,
        );

        parse_str($queryString, $normalized);

        return $request
            ->withUri($uri->withQuery($queryString))
            ->withQueryParams($normalized);
    }
}
