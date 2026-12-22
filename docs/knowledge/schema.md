# Schema data

**Scope** — The generated list schemas in `resources/schema/` and how to update them.

**Related knowledge** — [Entry point](../../AGENTS.md) · [Architecture](../architecture.md) · [`ListSchema`](../../src/Schema/ListSchema.php) · [Schema tests](../../tests/SchemaTest.php)

## Rules and decisions

- List-specific knowledge belongs in `resources/schema/*.php`, not in code. The parser,
  validator and writer contain no per-list logic; the only per-list logic is the cross rules in
  `Validator`, written against field names.
- The four data files are generated from the TypeScript sibling project (`src/schema/*.ts`
  upstream, one `ListSchema` per list type) and carry `doc` and `specRef` for every field.
  They start with a `// GENERATED` header: never edit them by hand.
- To change a rule, change the upstream schema and regenerate.

## Updating the schema

1. Change the upstream definition in the TypeScript project.
2. Export `{listenart, elements: [{min, max, def: {name, bare, since, fields: […]}}]}` as JSON.
3. Convert it to PHP arrays in the shape documented by `ListSchema::fromArray()`
   (`@phpstan-type SchemaData`).
4. Keep the `// GENERATED` header and run `composer check`.

## Pitfalls

- A changed value list can break existing fixtures when validating or writing. Run the full
  suite, not only the schema tests.
- If a schema change trips the strict writer, fix the data or the rule; never loosen the writer
  silently (see [architecture](../architecture.md)).

## Verification

`composer check`, especially `tests/SchemaTest.php` and `RoundTripTest`.
