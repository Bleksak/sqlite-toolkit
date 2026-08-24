# SELECT and Query Statements

The `select` family, faithful to the reference grammar.

## StatementInterface shape

```ebnf
select       ::= [WITH [RECURSIVE] wq-list] select-body
select-body  ::= oneselect {compound-op oneselect}
compound-op  ::= UNION [ALL] | EXCEPT | INTERSECT
```

Rules:

* Each `oneselect` in a compound chain is a plain `SELECT` or a `VALUES`
  rows term — both may appear in any position of the chain (e.g. `VALUES
  (1) UNION SELECT 2` and `SELECT 1 UNION VALUES (2)` both parse;
  semantic restrictions are the engine's, not the parser's).
* ORDER BY / LIMIT belong to the **last** `oneselect` only.
  `SELECT 1 ORDER BY 1 UNION SELECT 2` is a syntax error
  ("ORDER BY clause should come after UNION not before"); same for
  LIMIT (verified). The `WINDOW` clause, by contrast, may appear on any
  `oneselect` in the chain (verified: `SELECT 1 WINDOW w AS (ORDER BY 1)
  UNION SELECT 2` parses).
* A compound select may have at most `SQLITE_LIMIT_COMPOUND_SELECT`
  (default 50) terms; we do not enforce the limit — it is semantic.
* `UNION ALL` vs `UNION`: only `ALL` is accepted; `DISTINCT` after UNION
  is not.

## oneselect

```ebnf
oneselect ::= SELECT [DISTINCT|ALL] select-list
              [FROM seltab-list]
              [WHERE expr]
              [GROUP BY nexprlist]
              [HAVING expr]
              [WINDOW window-defn-list]
              [ORDER BY sort-list]
              [LIMIT limit-expr [OFFSET limit-expr]
               | LIMIT limit-expr COMMA limit-expr]
           | values-rows
```

* `DISTINCT` / `ALL` / (nothing) — the `distinct` marker. `ALL` after
  SELECT is accepted (means no distinct).
* Clauses appear **only** in the order above.

## select-list

```ebnf
select-list   ::= select-item {COMMA select-item}
select-item   ::= expr [AS name]
                | STAR
                | nm DOT STAR
```

* An alias may be: `AS nm`, a bare `id` (no AS), or a **string literal**
  (`SELECT 1 AS 'x'`).
* `*` — all columns. `t.*` — all columns of `t`. Both are `Star` /
  `QualifiedStar` AST nodes.
* Trailing comma is a syntax error.

## FROM clause and joins

```ebnf
seltab-list   ::= from-term {join-op from-term}
from-term     ::= nm dbnm-opt [as] [indexed-opt] [on-using]
                | nm dbnm-opt LP expr-list RP [as] [indexed-opt] [on-using]  ; table-valued function
                | LP select RP [as] [indexed-opt] [on-using]
                | LP seltab-list RP [as] [indexed-opt] [on-using]           ; parenthesized joins
as            ::= | AS nm | ids                      ; alias: "AS nm", bare id, bare string, or none
dbnm-opt      ::= | DOT nm
indexed-opt   ::= | INDEXED BY nm | NOT INDEXED
on-using      ::= | ON expr | USING LP nm {COMMA nm} RP
join-op       ::= COMMA | JOIN            ; inner join
                | JOIN_KW JOIN
                | JOIN_KW nm JOIN
                | JOIN_KW nm nm JOIN
join-keyword  ::= CROSS | FULL | INNER | LEFT | NATURAL | RIGHT | OUTER
```

* The clause order inside a from-term is fixed: alias → `INDEXED BY` /
  `NOT INDEXED` → `ON` / `USING`.

* `JOIN_KW` (CROSS / FULL / INNER / LEFT / NATURAL / RIGHT / OUTER) is a
  single lexer token shared by all seven words; the join *operator* is up
  to three such words before `JOIN`. The action code validates the
  combination at parse time and emits `unknown join type: X Y` for: any
  unknown word in the sequence, `CROSS OUTER`, `NATURAL OUTER`, bare
  `OUTER`, and `OUTER` alone. Note `LEFT RIGHT JOIN` **parses** (weird,
  but legal — verified); both LEFT and RIGHT flags are set.
* `ON expr` / `USING (nm, …)` follow the join; `USING` items are `nm`
  (identifier or string literal — `USING ("b")` parses, verified).
* `COMMA` is an implicit cross join.
* `NATURAL JOIN` may not carry `ON`/`USING` — rejected at parse time by
  the reference ("a NATURAL join may not have an ON or USING clause");
  we report the same error.
* **ON / USING ambiguity**: after a join, `ON` starts the join condition.
  In `INSERT … SELECT … JOIN … ON CONFLICT …` the reference parser
  resolves `ON` to the JOIN (the upsert `ON CONFLICT` would need a `WHERE`
  in between). We mirror that: `ON` after a FROM term belongs to the join.
* `USING (…)` items are `nm` — bare identifiers **or** string literals:
  `USING ("a")` / `USING ('b')` parse (verified); no dots.
* `INDEXED BY name` / `NOT INDEXED` are hints; stored verbatim.
* Table-valued function in FROM: `t(a, b, c)` — the argument list may
  contain any expressions (subqueries included); stored verbatim.
* Parenthesized joins `(t1 JOIN t2 ON …) JOIN t3 ON …` — the parenthesized
  form may also be a single `seltab-list` (which is hoisted, no alias).
* Subquery in FROM: `( SELECT … ) AS alias` — the alias is required
  semantically; syntactically optional (we store what's there).
* Table aliases: `AS nm`, a bare `id`, or a bare **string literal**
  (`FROM t 'x'` and `FROM t AS 'x'` both parse — verified).

## VALUES

```ebnf
values-rows   ::= VALUES LP nexprlist RP {COMMA LP nexprlist RP}
```

* Every row must have the same number of expressions (semantic check).
* A `VALUES` row may be a compound-select term: `VALUES (1), (2) UNION
  SELECT 3` parses (reference `oneselect ::= values` + compound chain).

## WITH (CTEs)

```ebnf
wq-list   ::= wq-item {COMMA wq-item}
wq-item   ::= nm [LP nm {COMMA nm} RP] AS [MATERIALIZED | NOT MATERIALIZED]?
              LP select RP
```

* `WITH RECURSIVE` marks the whole CTE list as recursive (at most one
  recursive reference per CTE — semantic).
* CTE column names: `nm` items — an identifier or a string literal
  (verified: `WITH x("a") AS (SELECT 1) SELECT * FROM x` parses). A
  per-name `COLLATE …` or `ASC|DESC` is rejected by the reference parser
  at parse time ("syntax error after column name \"…\"").
* `AS` is required; `MATERIALIZED` / `NOT MATERIALIZED` after it are
  optional hints.
* A CTE may be referenced in the main query and (when RECURSIVE)
  recursively in its own definition; scoping checks are not ours.
* The `WITH` prefix may also appear on INSERT/UPDATE/DELETE
  (see [04-data.md](04-data.md)).

## GROUP BY / HAVING

```ebnf
GROUP BY nexprlist     ; expressions only (no aliases), comma-separated
HAVING expr
```

## ORDER BY

```ebnf
ORDER BY sort-list      ; sort-item ::= expr [ASC|DESC] [NULLS FIRST|LAST]
```

* `expr` may be an integer (position in select-list) or an expression;
  position semantics are not checked.

## LIMIT

```ebnf
LIMIT limit-expr [OFFSET limit-expr]
LIMIT limit-expr COMMA limit-expr     ; second is the offset, first the limit
```

* `limit-expr` is any expression (may be a parameter).
* In the `LIMIT a, b` form, `a` is the limit and `b` is the offset.

## WINDOW clause

```ebnf
window-defn-list  ::= window-defn {COMMA window-defn}
window-defn       ::= nm AS LP window RP
window            ::= [nm] [PARTITION BY nexprlist] [ORDER BY sort-list] [frame]
frame             ::= [range-or-rows frame-bound-s
                       [BETWEEN frame-bound-s AND frame-bound-e]]
                      [EXCLUDE exclude-target]
```

* A `window` may *inherit* from a previously defined window by naming it
  first (`OVER base (PARTITION BY …)`).
* Frame and exclude-target rules are exactly as in
  [02-expressions.md](02-expressions.md) (section *Filter / OVER clauses*).
* `WINDOW` is only a keyword immediately before `nm AS` (lexer
  context-sensitivity, see lexical doc).

## EXPLAIN

`EXPLAIN select` and `EXPLAIN QUERY PLAN select` — see
[06-utility.md](06-utility.md). The parsed statement is a `Select` wrapped
in an `Explain` node with a `queryPlan` flag.
