# AGENTS.md

## Code quality

Use `mago lint`, `mago analyze`, and `mago fmt`. Prefer auto fixers over
manual fixes:

```sh
mago lint --fix --unsafe
mago analyze --fix --unsafe
mago fmt
```

Fix issues manually only if the auto fixers didn't work.

## Conventions

- Use DTOs instead of typed arrays / typed objects.
- Avoid self-made abbreviations - Ident vs Identifier, Tok vs Token. We can use common abbreviations such as `AST`, `len`, `pos`.
- use of `isset` or `array_key_exists` is prohibited
- 1 token = 1 state in the parser
- use of `assert` in non-test code is prohibited
