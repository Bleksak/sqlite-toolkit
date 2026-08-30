# SQLite SQL Grammar Specification

This document set specifies the SQL dialect that `bleksak/sqlite-parser` must
parse: the language accepted by **SQLite 3.54.0**.

## Purpose

We are building a SQL parser in PHP (namespace `Bleksak\SqliteToolkit`) that
accepts any statement the SQLite engine accepts and produces an AST with
source positions. This spec is the research result and the contract for the
implementation:

1. **Lexical grammar** — every token, literal, and identifier form the
   tokenizer must emit.
2. **Syntactic grammar** — the statement and expression rules, in EBNF,
   faithful to the official Lemon grammar.
3. **AST design** — the PHP node classes the parser builds.
4. **Parser design** — strategy, ambiguities, and error handling.

## Research sources

| Source | What it defines |
|---|---|
| SQLite `src/parse.y` (3.54.0) | The authoritative Lemon grammar: every statement, precedence, ambiguity resolution |
| SQLite `src/tokenize.c` (3.54.0) | The authoritative tokenizer: character classes, literal forms, keyword table, context-sensitive keywords |
| SQLite `tool/mkkeywordhash.c` (3.54.0) | The keyword → token table (148 words, aliases folded) |
| <https://www.sqlite.org/lang.html> | Human-readable language reference (used for cross-checking) |

Where SQLite's C grammar and this document disagree, **the C grammar wins**.
This spec was cross-checked empirically against a SQLite 3.53.4 runtime
(`python3` `sqlite3` module) for tricky cases (unterminated quotes, `1.e5`,
`0x1_0`, `@a::b`, `a->b`, keyword-as-name behavior, join-type validation,
generated-column keywords, trigger-body semicolons). 3.53.4 and 3.54.0
share the grammar used here; where a version difference is possible the
`parse.y` of 3.54.0 is the authority.

## Document map

| File | Topic |
|---|---|
| [01-lexical.md](01-lexical.md) | Characters, whitespace, comments, keywords, identifiers, literals, variables, operators |
| [02-expressions.md](02-expressions.md) | Expression grammar and operator precedence |
| [03-select.md](03-select.md) | `SELECT`, CTEs, compound selects, `VALUES`, joins, window definitions |
| [04-data.md](04-data.md) | `INSERT` / `UPDATE` / `DELETE` / `REPLACE`, `RETURNING`, upsert |
| [05-schema.md](05-schema.md) | `CREATE TABLE` / `INDEX` / `VIEW` / `TRIGGER` / `VIRTUAL TABLE`, `DROP`, `ALTER` |
| [06-utility.md](06-utility.md) | Transactions, savepoints, `ATTACH` / `DETACH`, `PRAGMA`, `VACUUM`, `REINDEX`, `ANALYZE`, `EXPLAIN` |
| [07-ast.md](07-ast.md) | PHP AST node classes |
| [08-parser-design.md](08-parser-design.md) | Parser strategy, keyword fallback, context-sensitive tokens, error handling |

## Notation

The grammar sections use EBNF:

```text
stmt            ::= SELECT select-item {COMMA select-item} [FROM ...]
select-item     ::= expression [AS name] | STAR | name DOT STAR
```

* `terminal` — a token or literal spelled as in SQL. Keywords are UPPERCASE.
* `lowercase-word` — a nonterminal (grammar rule); names match the official
  grammar's names (`select`, `expr`, `seltablist`, …) so both documents can be
  cross-referenced.
* `[x]` — `x` is optional.
* `{x}` — `x` repeats one or more times (comma-separated where obvious from
  context; lists are always written explicitly).
* `a | b` — alternation.
* `( … )` — grouping.
* `…` — elided rules referenced elsewhere in this document set.

Precedence is declared once in [02-expressions.md](02-expressions.md) and
applies to every expression context.

## Scope

**In scope** — everything the 3.54.0 parser accepts with default compile
options, including:

* All 148 keyword words, including the nonstandard extensions: `REPLACE`,
  upsert, `RETURNING`, generated columns, window functions, `GROUPS`
  frames, vectors, the `->` / `->>` arrow operators, table options
  `STRICT` / `WITHOUT ROWID`.
* `TEMPORARY` as an alias of `TEMP`.
* All five identifier quoting styles (bare, `"`, `` ` ``, `[ ]`, string).
* TCL variables `$var(args)` and `::` inside named variables.

**Out of scope** (documented, not parsed):

* The `EXPLAIN QUERY PLAN` output format (we parse the prefix, emit the flag).
* Virtual-table argument *semantics* — vtab args are parsed as an opaque token
  stream, exactly as SQLite does.
* `SQLITE_OMIT_*` build variants — we target the default (fully featured)
  build.

## Conventions for the implementation

* Parser: a hand-written state machine, one state per token consumed (see
  [08-parser-design.md](08-parser-design.md)).
* Lexer: single-pass, O(n), a generator the parser iterates. It hands over
  1024 tokens per yield rather than one; no lookahead, and no token list in
  memory.
* Errors: no error recovery. The first error throws `ParseError` carrying the
  failing token's offset, the token text, and a message.
* Positions: every token records its byte offset and length in the original
  input; every AST node records `start` and `end`.
* Diagnostics mirror SQLite's wording where sensible ("near \"X\": syntax
  error", "incomplete input").
