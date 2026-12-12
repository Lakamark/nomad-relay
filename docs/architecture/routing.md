# Routing Architecture

## Performance and Future Optimizations

The Router currently collects and validates route definitions on every call to `routes()`, `handle()`, or
`generateUri()`.

The Symfony route collection is rebuilt whenever request matching or URI generation is required.

This behavior is intentional during the initial development of NomadRelay Core.

### Current Decision

- Keep the Router immutable (`final readonly`).
- Avoid premature caching and optimization.
- Preserve a predictable module route collection process.
- Prioritize correctness, maintainability, and simplicity.

### Future Performance Testing

Before introducing any optimization, establish a reproducible performance baseline.

- [ ] Benchmark route collection and validation.
- [ ] Benchmark Symfony route collection construction.
- [ ] Benchmark HTTP request matching.
- [ ] Benchmark URI generation.
- [ ] Measure repeated calls within the same application lifecycle.
- [ ] Measure execution time and memory consumption.
- [ ] Evaluate performance with 10, 100, 1,000, and 10,000 routes.
- [ ] Compare the current implementation against a cached route collection.
- [ ] Evaluate the impact of caching on the module lifecycle.
- [ ] Verify that optimizations preserve existing routing behavior.

### Optimization Criteria

Caching or other optimizations should only be introduced when measurements demonstrate a meaningful performance
improvement.

Any optimization must preserve route ordering, validation rules, HTTP behavior, and URI generation.

**Status:** Deferred until the application lifecycle is established and representative performance measurements are
available.
