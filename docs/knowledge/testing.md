# Testing and fixtures

**Scope** — Running the suite, fixture rules and the quirks the real files encode.

**Related knowledge** — [Entry point](../../AGENTS.md) · [Architecture](../architecture.md) · [Diagnostics](../diagnostics.md) · [Fixture folders](../../tests/fixtures/)

## Rules and decisions

- Every fixture in `tests/fixtures/` is exercised by `RoundTripTest`: the schema-free round
  trip must stay byte-identical, synthetic files must parse without errors and DSV6 files must
  be rejected. Keep `raw` and `eol` of items untouched.
- Prefer small inline strings for rule tests; `ValidatorTest::HEAD` is a valid header.
- Examples in `examples/` are runnable docs, executed by `tests/ExamplesTest.php`; keep them
  working and extend them when a documented flow changes.
- After changing the parser, run the whole suite: the real fixtures encode many quirks.
- CI runs the suite on PHP 8.4 and 8.5 with the highest and lowest dependencies. Keep the code
  compatible with the declared minimum (PHP 8.4) and free of extension requirements.

## Fixtures

`tests/fixtures/real/` holds anonymised files from the wild, `tests/fixtures/synth/` synthetic
ones. Fixture files are byte-exact (mixed CRLF/LF on purpose, `-text` in `.gitattributes`):
never re-save them through an editor that normalises line endings.

Expected numbers from the 142 real fixtures: 5 DSV6 files rejected, 53 empty required fields
in 28 files, 78 unterminated field lists. They match the upstream project's measurements; if a
change moves them, explain why.

Never add real personal data. DSV files contain names and years of birth of (often young)
swimmers; new samples must be synthetic or anonymised.

## Pitfalls

- Don't "fix" a fixture to make a test pass — fix the code or document the quirk.
- Never assert on a diagnostic `message`: it is not API. Assert on `code`, `severity` and `data`.

## Verification

```bash
composer test
vendor/bin/phpunit --filter RoundTripTest
vendor/bin/phpunit --filter ExamplesTest
```
