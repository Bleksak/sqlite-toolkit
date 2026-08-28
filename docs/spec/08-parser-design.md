# Parser Design

How the parser implements the grammar in this document set, including
the tricky parts.

## Strategy

* Two layers:
  1. **Lexer** — single pass over the byte string, producing a lazy token
     stream (a generator). Each pull yields the next 1024 tokens; the
     stream is never materialized into a list. Context-sensitive keywords
     (`WINDOW`/`OVER`/`FILTER`) are resolved here using the previous token
     plus one character-level peek, exactly as the reference driver does.
  2. **Parser** — a state machine. **One token, one state**: every token
     is fed to the current state, which consumes it and returns the state
     the machine is in afterwards. Each state is a class named for the
     grammar position it stands in, and the accumulated parse lives in
     the state itself. `Parser::parse()` is that loop, and holds the
     current state in a local for the length of it — a token reaches the
     state that consumes it with no call and no property read in between.
     There is no machine object beside the states: they are the machine,
     and `ParseError::unexpected()` and `::incomplete()` are the two
     errors any of them can raise.
* **No lookahead.** The parser never peeks past the token in hand and
  never puts one back. A decision that a
  recursive-descent parser would take by peeking is taken here by
  *waiting*: the machine moves to a state that holds what it has and lets
  the next token settle it. The non-LL(1) spots are listed in
  *Ambiguities* and each has a concrete resolution in those terms.
* Where the grammar's shape repeats, a sub-machine reads it and a **host**
  receives the result — expressions, sort lists, FROM lists, SET lists,
  RETURNING lists, declared types, REFERENCES clauses, window
  specifications, VALUES rows. A sub-machine ends at the first token it
  cannot use; the host's state then consumes that token. That is what
  lets a nested select end at `)` in a subquery and at `;` at the top
  level without either side knowing about the other.
* A `match` over enum cases is a linear scan of the arms, not a jump
  table — PHP builds one only for literal ints and strings. It costs
  about 4 ns an arm, and a `default` pays for every arm above it. It
  does not matter in most states, which dispatch on one or two kinds,
  but the arms of the two hot expression states are ordered by measured
  frequency and the comments there say so. Reordering them was worth
  5%; if you add an arm, add it in its place rather than at the end.
* Expressions fold by an operand stack and a stack of operators that have
  been read but whose operands are not all in yet. When a token of looser
  or equal binding arrives, everything binding at least as tightly folds
  first — which is what nests `a + b * c` as `a + (b * c)` with nothing
  read ahead.
* The parser iterates the lexer's generator — it needs no cursor, because
  it never looks at any token but the one in hand. The generator yields
  1024 tokens at a time rather than one: a batch handed over, not a window
  to look around in, and the parse loop reads it a token at a time exactly
  as before. Suspending and resuming the generator once per token measured
  about a tenth of a whole parse, and 1024 holds 146 KB of tokens where the
  whole list would hold 62 MB of them and win less. No token list is kept
  in memory. `ParseError` is thrown and propagates (no recovery).
* Invariants are carried by the type system rather than checked at run
  time. A state's parts are declared non-nullable and undefaulted, so a
  state cannot read one before the path that fills it in has run, and
  where a value has two shapes the two are two classes. What is left to
  throw is bad input, which is a `ParseError`.

## Keyword fallback (keywords as identifiers)

The reference lexer emits a keyword token per word (148 words; see lexical
doc) and the Lemon grammar declares `%fallback ID` for 78 of them. The
fallback applies **state-dependently**: a keyword is accepted as an
identifier exactly where the keyword token cannot be shifted as itself. A
state machine implements the same effect with **selective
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

## Decisions taken without lookahead

Each of these would need a peek in a recursive-descent parser. The state
machine takes them by waiting instead: it keeps what it has read in a
state of its own and lets the next token decide.

1. **`WINDOW`**: lexer-side — only a keyword if followed by `ID AS`.
2. **`OVER`**: lexer-side — previous token `)`, next token `(` or `ID`.
3. **`FILTER`**: lexer-side — previous token `)`, next token `(`.
4. **`ON` after a FROM-term** in `INSERT … SELECT … JOIN …`: `ON` is
   consumed as the join's condition; the upsert `ON CONFLICT` is only
   reachable once the select has completed, so no decision is needed.
5. **`AS` in CTE definitions**: `AS` is *required* (the `wqas` production
   has no empty alternative), so the state after the optional column list
   simply demands it.
6. **`expr` vs vector vs subquery in parentheses**: `(` opens a frame. A
   `SELECT` right after it starts a subquery; otherwise the frame
   collects comma-separated expressions, and the closing `)` decides —
   one item is grouping, two or more a row value.
7. **`LIMIT a, b`**: the limit expression ends at whichever of `OFFSET`,
   `,`, `;` or end-of-input arrives; the state that owns the clause knows
   which form each means.
8. **`DEFAULT` in column constraints**: the state after `DEFAULT` reads
   one token and that settles the form — `+`/`-` a signed term, `(` a
   parenthesized expression, a literal a term, and any other legal name a
   bare word (the string form).
9. **`trigger` body**: statements are recognized by their first keyword
   (`UPDATE`, `INSERT`, `REPLACE`, `DELETE`, `VALUES`, or `SELECT`).
10. **`create-table` body**: `(` then entries. Each entry is a column
    definition unless its first token starts a table constraint
    (`CONSTRAINT` / `PRIMARY` / `UNIQUE` / `CHECK` / `FOREIGN`), so no
    decision spans two tokens. Commas between constraints are optional.
    Table options come **after the closing paren**, where only
    `table-option` / `;` are legal.
11. **A name at the start of an expression**: the state holds the name
    until the next token says what it is — `.` a qualified reference, `(`
    a call, `.` then `*` a qualified star, anything else a bare column
    reference.
12. **A declared type**: a run of words that ends at the first token that
    cannot continue it. Since the constraint keywords that are also legal
    names (`GENERATED`, `DEFERRABLE`, `INITIALLY`) would otherwise be
    read as type words, the type stops before them.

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
| 2 | `expr` after `(` — grouping vs vector vs subquery | `SELECT` right after `(` starts a subquery; otherwise the frame collects expressions and the close decides: one item is grouping, two or more a row value. |
| 3 | `SELECT` after `(` — subquery vs `SELECT`-as-function… | There is no function named SELECT; `(` + select-start is always a subquery. |
| 4 | `nm LP …` — table-valued function vs parenthesized expression | Context-dependent: in FROM position it's a table function; in expression position `nm (` with the name not followed by expr-start is a call only if `(` — parse as call (a bare name followed by `(` is never "name then parenthesized expr" in SQLite). |
| 5 | `CREATE TABLE ( … )` — column list vs `AS select` | `AS` is checked immediately after the closing paren of the name… precisely: after `fullname`, if the next token is `(` parse the body; if `AS` parse the select. |
| 6 | `UPDATE OF idlist` vs `UPDATE orconf fullname` | `OF` immediately after `UPDATE` in trigger-event position; elsewhere `UPDATE` starts a statement. Context (trigger decl vs command list) decides. |
| 7 | `END` | Token for both `CASE … END`, trigger `BEGIN … END`, and `COMMIT`/`END`. Decided by the calling context (trigger bodies are parsed inside `BEGIN … END`; case expressions inside `CASE`). |
| 8 | `NOT` | Starts: `NOT NULL` (constraint/postfix), `NOT BETWEEN`, `NOT IN`, `NOT LIKE` family, `NOT DEFERRABLE`, `NOT INDEXED`, `NOT EXISTS` (i.e. unary `NOT` applied to `EXISTS (…)`), boolean `NOT expr`, `NOT MATERIALIZED` (CTE). Each parser method that starts with `NOT` is called from a context that knows which form to attempt; `NOT` in expression position tries, in order: `NOT BETWEEN`, `NOT IN`, `NOT LIKE/GLOB/REGEXP/MATCH` (as part of the like production, i.e. the operator is parsed as `[NOT] op`), `NOT NULL` postfix, else unary `NOT expr`. Because the *operators* come after the left operand in the binary productions, `NOT` before an operator only occurs in: `NOT BETWEEN`, `NOT IN`, `NOT LIKE…`, and unary. |
| 9 | `expr NOT NULL` vs `expr NOT NULL` in constraints | Postfix `NOT NULL` after an expression is the NOTNULL operator; in constraint position `NOT NULL` is a constraint. Different parser methods, no clash. |
| 10 | `IS` | `IS NOT DISTINCT FROM`, `IS DISTINCT FROM`, `IS NOT expr`, `IS expr`, `IS NULL` (→ isnull). `IS`, `IS NOT` and `IS [NOT] DISTINCT` each get a state, so `NULL`, `DISTINCT` and an operand are told apart by the token that arrives. |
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
  driver recovers to the next `;` for scripts; a caller that wants that
  can split on statement boundaries itself — the *parser* does not
  recover.)

## Limits and resources

* No expression-depth limit in the parser (the reference default is
  `SQLITE_MAX_EXPR_DEPTH` = 100; CPython's `sqlite3` module compiles with
  10000, which is why deep expressions pass in our cross-checks). Nesting
  costs heap, not stack: parentheses push frames onto the expression
  stack and nested statements chain hosts, so there is no recursion to
  overflow.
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
