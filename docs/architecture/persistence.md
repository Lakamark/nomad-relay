# Persistence architecture

Status: provisional internal design reference. Public developer documentation will be rewritten once implementation stabilizes.

## Principles

Hydration is optional and performed only when needed. Prefer explicit SQL, composition, strong types and small components. Do not impose an ORM, a database engine or a universal repository abstraction.

## Responsibilities

- Core: reusable contracts and independent utilities where justified by concrete use cases.
- Skeleton: default SQLite configuration, DBAL connection assembly and optional hydration integration through PHP-DI.
- Application modules: concrete repositories, rows, queries, transactions and domain validation.

Use DBAL directly for scalar and associative results. Prefer native construction for simple typed rows and optional Symfony Serializer for complex mappings. Use individual hydration rather than ArrayDenormalizer by default when generic type inference matters.

Use fetchAssociative for single rows, bounded fetchAllAssociative for small collections and iterateAssociative for progressive consumption. Select only required columns. Verify driver buffering and cursor lifetime. Do not accumulate streamed results unless required.

Readonly rows may be constructed after insertion using a generated identifier and a subsequent read. The tested SQLite lastInsertId strategy is not a universal database contract. Transactions and generated identifier semantics remain repository responsibilities.

## Candidate contracts

A minimal generic HydratorInterface may accept an associative array and a class-string<T>, returning T. Introduce it only when the implementation demonstrates a useful substitution boundary. Do not require repositories or rows to implement marker interfaces. Do not introduce a base repository, custom query builder, identity map or unit of work without evidence.

Symfony integration should remain optional; dependency packaging is unresolved. Existing Core dependencies must be audited before changing Composer configuration.

## Implementation sequence

1. Strict native date parser and regression tests.
2. Minimal hydration contract and optional Symfony adapter, if justified.
3. DBAL integration and Skeleton configuration.
4. Validate with a real UserProfile module.

See ../experiments/hydration.md for measured evidence and datetime.md for conversion policy.
