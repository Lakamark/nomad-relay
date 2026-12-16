<?php

declare(strict_types=1);

namespace NomadRelay\Http;

use NomadRelay\Routing\Router;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;

/**
 * Exposes the HttpFoundation router as a PSR-15 request handler.
 *
 * Bridges PSR-7 HTTP messages and Symfony HttpFoundation,
 * allowing the router to participate in a PSR-15 middleware pipeline.
 */
final readonly class RouterRequestHandler implements RequestHandlerInterface
{
    /**
     * Creates a request handler with the required HTTP message converters.
     *
     * @param Router $router Router responsible for HTTP request dispatching.
     * @param HttpFoundationFactory $httpFoundationFactory PSR-7 to HttpFoundation converter.
     * @param PsrHttpFactory $psrHttpFactory HttpFoundation to PSR-7 converter.
     */
    public function __construct(
        private Router $router,
        private HttpFoundationFactory $httpFoundationFactory,
        private PsrHttpFactory $psrHttpFactory,
    ) {
    }

    /**
     * Converts and dispatches a PSR-7 server request.
     *
     * The request is converted to HttpFoundation before dispatching.
     * The resulting response is converted back to PSR-7.
     */
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $httpRequest = $this->httpFoundationFactory->createRequest($request);

        $httpResponse = $this->router->handle($httpRequest);

        return $this->psrHttpFactory->createResponse($httpResponse);
    }
}
