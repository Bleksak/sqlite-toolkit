# Parser Design

How the recursive-descent parser implements the grammar in this document
set, including the tricky parts.

## Strategy

* Two layers:
  1. **Lexer** — single pass over the byte string, producing a lazy token
     stream (a generator). Each pull yields exactly one token; the stream
     is never materialized into a list. Context-sensitive keywords
     (`WINDOW`/`OVER`/`FILTER`) are resolved here using the previous token
     plus one-token lookahead, exactly as the reference driver does.
  2. **Parser** — hand-written recursive descent, one method per
     nonterminal (method names mirror the grammar nonterminal names:
     `parseSelect()`, `parseExpr()`, …). One-token lookahead is the
     normal budget; a few places need two tokens (documented below).
* No grammar tables, no backtracking beyond the documented lookahead
  points. The grammar is nearly LL(1); the non-LL(1) spots are listed in
  *Ambiguities* and each has a concrete resolution.
* The parser holds a `TokenStream` cursor over the lexer generator:
  `current()` reads the token at the cursor, `peekAt($offset)` looks
  ahead, and `next()`, `take()`, `eat($kind)` consume. All parse methods
  read and consume through the stream; there is no cursor state threaded
  between methods and no token list kept in memory. `ParseError` is
  thrown and propagates (no recovery).
* A driver synthesizes a `;` at end-of-input before EOF so the last
  statement parses without a trailing semicolon (reference behavior).

## Keyword fallback (keywords as identifiers)

The reference lexer emits a keyword token per word (148 words; see lexical
doc) and the Lemon grammar declares `%fallback ID` for 78 of them. The
fallback applies **state-dependently**: a keyword is accepted as an
identifier exactly where the keyword token cannot be shifted as itself. A
recursive-descent parser implements the same effect with **selective
acceptance**:

* `isName()` accepts an `ID` token (quoted or not), a `STRING` token, or
  any keyword token **not** in the 58 never-name keywords; the `WINDOW` /
  `OVER` / `FILTER` keyword forms are excluded. It builds a `Name` node.
* `isExprName()` (expression start: bare column reference or call name)
  is `isName()` minus `RAISE`; the expression-starting keywords `CAST` /
  `CURRENT_*` are unreachable there (parsed first as their forms). This is
  what makes `SELECT cast FROM t` a syntax error while
  `SELECT like FROM t` is a column reference and
  `replace('a', 'b', 'c')` a call.
* Where a *specific* keyword is expected (e.g. `FROM`), the parser checks
  that token type directly and does not fall back.
* Positions sensitive to this are handled by the rules in the grammar
documents (e.g. `ON` after a FROM-term belongs to the join; see
  *Ambiguities*).

## Lookahead points (2-token lookahead)

1. **`WINDOW`**: lexer-side — only a keyword if followed by `ID AS`.
2. **`OVER`**: lexer-side — previous token `)`, next token `(` or `ID`.
3. **`FILTER`**: lexer-side — previous token `)`, next token `(`.
4. **`ON` after FROM-term** in `INSERT … SELECT … JOIN …`: after
   `seltab-list` inside an insert-source select, `ON` is consumed as the
   join's condition; the upsert `ON CONFLICT` is only tried at the top
   level of the insert, after the select has completed. No extra
   lookahead needed — the select's FROM parser consumes `ON expr` as the
   join condition (documented resolution, same as reference).
5. **`AS` in CTE definitions**: `wqitem` = `nm [(cols)] AS [MATERIALIZED | NOT MATERIALIZED] (select)`. `AS` is *required* (verified: the `wqas` production has no empty alternative). After the optional column list, the parser simply requires `AS`.
6. **`expr` vs vector in parentheses**: `(` in expression position —
   parse an expression; if the next token is `,` it is a vector; if `)`
   it is grouping; else error. One-token lookahead after the first expr.
7. **`LIMIT a, b`**: after parsing the first limit expression, peek for
   `,` (offset form) vs `OFFSET`.
8. **`DEFAULT` in column constraints**: `DEFAULT` followed by a `+`/`-`
   sign, a primary, or a bare `id` — decide by peeking one token:
   `+`/`-` → signed; `id` that is *not* a primary-starting token → bare
   word default; else expression. (A bare word followed by anything that
   cannot continue an expression — `,`, `)`, another constraint keyword —
   is the word form; this is the reference behavior: `DEFAULT (expr)` and
   `DEFAULT +x` need parens/sign, `DEFAULT x` where `x` is a keyword like
   `NULL` is also the word form.)
9. **`trigger` body**: statements are recognized by their first keyword
   (`UPDATE`, `INSERT`, `REPLACE`, `DELETE`, or a select-start); one
   token.
10. **`create-table` body**: `(` then columns, then — if the next token is
    `COMMA` — the constraint list (entries starting with `CONSTRAINT` /
    `PRIMARY` / `UNIQUE` / `CHECK` / `FOREIGN`, or a bare `CONSTRAINT nm`
    name-only entry); commas between constraints are optional, so after a
    constraint a bare word that is not a constraint starter is… not
    possible — constraints cannot be followed by columns. Table options
    (`STRICT`, `WITHOUT ROWID`) come **after the closing paren**, where
    there is no ambiguity: after `RP` only `table-option` / `;` are
    legal.

## Context-sensitive keywords (lexer)

The lexer keeps `lastToken` and, when it reads the word `WINDOW`, `OVER`,
or `FILTER`, applies the reference rules (see lexical doc). Consequences
the parser can rely on:

* `over`/`filter`/`window` outside those contexts are plain `ID` tokens.
* `OVER` after `)` with next token not `(`/`ID` (e.g. `f() OVER x` is
  actually fine — `x` is an `ID`) — covered: `ID` is accepted.
* `OVER` at statement start (`SELECT over FROM t`) → `ID` (column name).

## Ambiguities and resolutions

| # | Ambiguity | Resolution (matches reference) |
|---|---|---|
| 1 | `ON` in `INSERT … SELECT … JOIN … ON CONFLICT …` | `ON` belongs to the JOIN. Real upserts need `WHERE true` inserted before `ON CONFLICT`. |
| 2 | `expr` after `(` — grouping vs vector vs subquery | Parse one `expr`; `,` → vector; `)` → grouping; `SELECT`/`WITH`/`VALUES` as first token → subquery (peek before choosing). |
| 3 | `SELECT` after `(` — subquery vs `SELECT`-as-function… | There is no function named SELECT; `(` + select-start is always a subquery. |
| 4 | `nm LP …` — table-valued function vs parenthesized expression | Context-dependent: in FROM position it's a table function; in expression position `nm (` with the name not followed by expr-start is a call only if `(` — parse as call (a bare name followed by `(` is never "name then parenthesized expr" in SQLite). |
| 5 | `CREATE TABLE ( … )` — column list vs `AS select` | `AS` is checked immediately after the closing paren of the name… precisely: after `fullname`, if the next token is `(` parse the body; if `AS` parse the select. |
| 6 | `UPDATE OF idlist` vs `UPDATE orconf fullname` | `OF` immediately after `UPDATE` in trigger-event position; elsewhere `UPDATE` starts a statement. Context (trigger decl vs command list) decides. |
| 7 | `END` | Token for both `CASE … END`, trigger `BEGIN … END`, and `COMMIT`/`END`. Decided by the calling context (trigger bodies are parsed inside `BEGIN … END`; case expressions inside `CASE`). |
| 8 | `NOT` | Starts: `NOT NULL` (constraint/postfix), `NOT BETWEEN`, `NOT IN`, `NOT LIKE` family, `NOT DEFERRABLE`, `NOT INDEXED`, `NOT EXISTS` (i.e. unary `NOT` applied to `EXISTS (…)`), boolean `NOT expr`, `NOT MATERIALIZED` (CTE). Each parser method that starts with `NOT` is called from a context that knows which form to attempt; `NOT` in expression position tries, in order: `NOT BETWEEN`, `NOT IN`, `NOT LIKE/GLOB/REGEXP/MATCH` (as part of the like production, i.e. the operator is parsed as `[NOT] op`), `NOT NULL` postfix, else unary `NOT expr`. Because the *operators* come after the left operand in the binary productions, `NOT` before an operator only occurs in: `NOT BETWEEN`, `NOT IN`, `NOT LIKE…`, and unary. |
| 9 | `expr NOT NULL` vs `expr NOT NULL` in constraints | Postfix `NOT NULL` after an expression is the NOTNULL operator; in constraint position `NOT NULL` is a constraint. Different parser methods, no clash. |
| 10 | `IS` | `IS NOT DISTINCT FROM`, `IS DISTINCT FROM`, `IS NOT expr`, `IS expr`, `IS NULL` (→ isnull). After `IS`, peek `NOT`/`DISTINCT`, else parse `expr`. |
| 11 | `LIMIT` comma form | `LIMIT a , b` vs two expressions separated by comma in some other context — `LIMIT` only appears in the select tail, so safe. |
| 12 | `CASE` operand | After `CASE`, if the next token is `WHEN` there is no operand; else parse one `expr`. One token. |

## Error handling

* `ParseError extends \RuntimeException` with `public readonly int $offset`,
  `public readonly ?string $token`, and a message.
* Every parser method validates its expectation and throws with the
  offending token's offset/text. The message for an unexpected token in a
  statement context is `near "<text>": syntax error`; for EOF it is
  `incomplete input`.
* Lexer errors (unterminated quote/bracket, illegal bytes, malformed
  numbers) also throw `ParseError` with the token's span.
* No error recovery: parsing stops at the first error. (The reference
  driver recovers to the next `;` for scripts; `parseScript` can wrap each
  statement in try/catch and continue — the *parser* itself does not
  recover.)

## Limits and resources

* No expression-depth limit in the parser (the reference default is
  `SQLITE_MAX_EXPR_DEPTH` = 100; CPython's `sqlite3` module compiles with
  10000, which is why deep expressions pass in our cross-checks). Recursion
  is PHP call-stack bounded — a deeply nested expression may hit PHP's
  stack limit. Mitigation (if needed later): iterative paren parsing or a
  `max_depth` constructor option. Noted, not built.
* No SQL length limit (reference default is 1 MB via
  `SQLITE_LIMIT_SQL_LENGTH`).

## Verification plan

* **Conformance corpus**: a `tests/cases/` directory of `.sql` files
  (valid) and `.invalid.sql` files, run by a small runner that:
  1. parses each case (expecting success/failure), and
  2. cross-checks valid cases against `python3 -c "import sqlite3;
     sqlite3.connect(':memory:').execute(<sql>)"` where the statement has
     no side effects requiring setup (DDL + DML on an in-memory schema,
     run both in the same script order).
* **Lexer unit tests** for every edge in the lexical doc's tables
  (`1.e5`, `0x1_`, `$(1)`, `@a::b`, `->>`, `""`, `` ``` ` ``, `[a]`, …).
* **Round-trip property** (later, optional): re-serialization of the AST to
  SQL and re-parsing yields an isomorphic tree.
