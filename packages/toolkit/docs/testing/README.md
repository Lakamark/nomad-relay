# Test Community modules

[Run a complete example](module-testing.md) with a handwritten module, an
injected service and a GET request. The example also includes a JSON endpoint.

`NomadRelay\Toolkit\Testing\ModuleTestApplication` runs requests in the same
PHP process as your test. Each call to `create()` builds a fresh Core container
and enables the supplied modules in order. You can use the returned PSR-7
responses with PHPUnit or a standalone PHP script.

## Choose a request method

| Task | Call |
| --- | --- |
| Read a resource | `get($uri, $headers = [], $query = [])` |
| Send raw content | `post($uri, $headers = [], $body = null, $query = [])` |
| Send JSON | `postJson($uri, $data, $headers = [], $query = [])` |
| Choose any HTTP method | `request($method, $uri, $headers = [], $body = null, $query = [])` |
| Choose any HTTP method with JSON | `requestJson($method, $uri, $data, $headers = [], $query = [])` |

`put()`, `patch()` and `delete()` follow the same signature as `post()`.
Their JSON counterparts follow `postJson()`. Use `delete($uri)` for an
empty request. Calling `deleteJson($uri, null)` sends the JSON value `null`.

## Isolation

Create a new application for each independent scenario. Requests sent through
one application share its services. Supply new service objects when testing
different configurations. A fresh container cannot isolate a shared database,
filesystem or external API. Use test-specific services for those dependencies.

## Test application diagnostics

Use [FakeDiagnostic](fake-diagnostics.md) to simulate results and failures
and verify how often the application inspects a service.

[Testing guide](module-testing.md) · [Toolkit overview](../../README.md)
