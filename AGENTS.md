# AGENTS.md

Guidance for AI coding agents and human contributors working in this repository.

`steffenr/dsv-php` — a PHP **≥ 8.4** library to parse, validate and write DSV7/DSV8 files
(German swimming federation data exchange format). It is a port of the TypeScript library
[`@schroeer-haren/dsv`](https://github.com/schroeer-haren/dsv); schemas and fixtures come from
there. No runtime dependencies. Public entry point: `src/Dsv.php`.

## Workflow

1. Inspect the affected code, callers and tests. Start with the guidance for your task below.
2. Follow cross-links when a change spans domains. Reuse existing patterns and keep the change
   focused.
3. Add a regression test for every bug fix. Run the [checks](#checks) and report any gaps.

## Checks

```bash
composer install
composer test        # PHPUnit
composer stan        # PHPStan, level max (src, tests, examples)
composer cs          # php-cs-fixer, dry run
composer cs:fix      # apply code style
composer check       # cs + stan + test — must be green before every commit
vendor/bin/phpunit --filter RoundTripTest     # one class
php bin/dsv validate examples/data/meeting.dsv7
```

Run focused checks while editing and `composer check` at HEAD before pushing.

## Core rules

1. **Lenient reading, strict writing.** Reading reports problems as `Diagnostic`s and keeps
   going; real files are not spec-conformant. Writing re-parses its own output and refuses on
   anything not explicitly allowed (`Writer::isWriteFailure`). Do not relax one to fix the other.
2. **Don't throw on file content** when parsing. Return diagnostics. Exceptions are for caller
   mistakes (writing invalid data, encoding out-of-range values) and I/O.
3. **The list type comes from `FORMAT`**, never from a file name.
4. **Round trip must stay byte-identical** at the schema-free level
   (`RoundTripTest` over every fixture). Keep `raw` and `eol` of items untouched. See
   [fixtures](docs/knowledge/testing.md#fixtures).
5. **List-specific knowledge belongs in `resources/schema/*.php`**, not in code. The only
   per-list logic is the cross rules in `Validator`, written against field names. See
   [schema data](docs/knowledge/schema.md).
6. **Numbers are `?int`; invalid is `null`, never `0`.** Times are integer hundredths;
   `Datum` is a triple (no `DateTime`).
7. **Defaults of the specification are applied in the graph only** (`RecordReader`), never to
   `TypedRecord`s — they are the basis for writing.
8. **Diagnostic `message` is not API.** Tests and callers assert on `code`/`severity`/`data`.
9. **No runtime dependencies**, no `ext-*` requirements. Dev tools only.
10. **Never commit real personal data.** DSV files contain names/years of birth of (often
    young) swimmers. Only the anonymised `tests/fixtures/real/` and synthetic data are allowed.
    New sample files must be synthetic or anonymised.

## Find guidance by task

| Task | Read |
| --- | --- |
| Understand the design | [Architecture](docs/architecture.md) |
| Change parsing, validation or writing | [Architecture](docs/architecture.md) · [Diagnostics](docs/diagnostics.md) |
| Handle a quirk of a real file | [Formats](docs/formats.md) · [Diagnostics](docs/diagnostics.md) |
| Add or change the public API | [API reference](docs/api.md) |
| Write usage or integration docs | [Usage](docs/usage.md) · [Integration](docs/integration.md) |
| Run tests or touch fixtures | [Testing](docs/knowledge/testing.md) |
| Update schema data | [Schema data](docs/knowledge/schema.md) |
| Release or write changelog entries | [Releasing](docs/knowledge/releasing.md) |
| Contribute a change | [CONTRIBUTING.md](CONTRIBUTING.md) |

## Layout

```
src/Dsv.php            public facade (static)
src/Lexer, Document    schema-free level
src/Schema             ListType, ListSchema, ElementDef, FieldDef, EnumValue
src/Validate           Validator (all rules)
src/Typed, Parser.php  typed level
src/Write              strict writer
src/Graph              projectors + node classes
src/Values             Zeit / Datum / Uhrzeit
src/Cli                bin/dsv engine
resources/schema/      GENERATED schema data (4 files) — do not hand-edit
tests/                 PHPUnit; tests/fixtures/{real,synth}
examples/              runnable docs, executed by tests/ExamplesTest.php
docs/                  usage, integration, api, formats, diagnostics, architecture, knowledge
```

## Code conventions

- `declare(strict_types=1);` in every file. PER-CS 3.0 via php-cs-fixer (`.php-cs-fixer.dist.php`).
- `final` classes, `readonly` wherever the object is a value; enums for closed sets.
- Property hooks / asymmetric visibility are allowed (PHP 8.4); don't use anything newer than 8.4.
- PHPStan **level max** with no baseline and no `@phpstan-ignore`. Fix the types.
- English for code, identifiers, comments and docs. DSV domain terms stay German
  (`Wettkampf`, `Abschnitt`, `Zwischenzeit`, field names from the standard).
- Public API additions need: a test, an entry in `docs/api.md`, a line in `CHANGELOG.md`.
- Commits: [Conventional Commits](https://www.conventionalcommits.org/) in English, imperative,
  lower case: `feat: …`, `fix: …`, `docs: …`, `test: …`, `refactor: …`, `chore: …`, `ci: …`.

## Maintain knowledge

Update the relevant source in the same change. Document behaviour in [docs/](docs/) and keep the
[README](README.md) overview current. Design decisions live in
[docs/architecture.md](docs/architecture.md), procedures and domain details in
[docs/knowledge/](docs/knowledge/), global rules here. Explain why and link to the code or tests.

[CLAUDE.md](CLAUDE.md) stays a one-line `@AGENTS.md` import for Claude Code. After editing a link
in this file or in a knowledge page, run `vendor/bin/phpunit --filter KnowledgeLinks`.

## Don't

- Don't add a runtime dependency or a framework integration into `src/`.
- Don't "fix" fixtures to make a test pass — fix the code or document the quirk.
- Don't catch and swallow `DsvWriteException`; surface the diagnostics.
- Don't edit generated schema files by hand.
