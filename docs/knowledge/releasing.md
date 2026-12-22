# Releasing

**Scope** — Versioning, the one-button release and the changelog.

**Related knowledge** — [Entry point](../../AGENTS.md) · [Release workflow](../../.github/workflows/release.yml) · [`prepare-release.sh`](../../.github/scripts/prepare-release.sh) · [CHANGELOG](../../CHANGELOG.md)

## Rules and decisions

- SemVer; `0.x` while the API settles.
- Releases are one button: GitHub → Actions → **Release** → *Run workflow* on `main`
  (`bump`: auto/patch/minor/major, or an explicit `version`; `dry_run` only previews).
- The workflow runs all checks, derives the version from Conventional Commits (`feat` → minor,
  `fix` → patch, breaking → major, minor while 0.x), writes the new section into
  `CHANGELOG.md`, commits `chore(release): vX.Y.Z`, tags, pushes and creates the GitHub
  release. Packagist picks up the tag.
- Write good commit subjects: they become the changelog (`docs`/`test`/`chore`/`ci`/`build`
  are not listed). Hand-written entries under `Unreleased` are kept.
- Pushing a `vX.Y.Z` tag manually still works (checks + release).
- There is no version field in `composer.json` on purpose.

## Pitfalls

- A release from anything but `main` is refused; merge first.
- A vague commit subject produces a thin changelog entry; improve it before merging.

## Verification

Run the workflow with `dry_run` enabled and read the version and changelog it prints before a
real release.
