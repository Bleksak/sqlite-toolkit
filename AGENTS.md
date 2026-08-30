# AGENTS.md

## Code quality

Use `mago lint`, `mago analyze`, and `mago fmt`. Prefer auto fixers over
manual fixes:

```sh
mago lint --fix --unsafe
mago analyze --fix --unsafe
mago fmt
```

Fix issues manually only if the auto fixers aren't enough.

## Conventions

- Use DTOs instead of typed arrays / typed objects.
- Avoid self-made abbreviations - Ident vs Identifier, Tok vs Token. We can use common abbreviations such as `AST`, `len`, `pos`. If unsure, just use the non-abbreviation version.
- use of `isset` or `array_key_exists` is prohibited
- use of `assert` in non-test code is prohibited
