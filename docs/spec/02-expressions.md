# Expressions

The expression grammar, faithful to the `expr` / `term` rules of the
official grammar. Expressions appear in: `SELECT` lists, `WHERE`, `HAVING`,
`ORDER BY`, `GROUP BY`, function arguments, `CASE`, join `ON`/`USING`,
`SET` lists, trigger bodies, `CHECK` constraints, `DEFAULT` values, index
`WHERE` clauses, upsert clauses, and window definitions.

## Precedence (low → high)

Exactly as declared in the reference grammar's `%left`/`%right`/
`%nonassoc` directives, plus the per-rule `[SYM]` precedence markers:

```text
1  OR                         (left)
2  AND                        (left)
3  NOT (unary prefix)          (right)
4  =  ==  !=  <>              (left)
   IS / IS NOT / IS [NOT] DISTINCT FROM      (left)
   ISNULL  NOTNULL  NOT NULL   (postfix)
   LIKE  GLOB  REGEXP  MATCH   (incl. NOT forms)
   BETWEEN [NOT] AND
   [NOT] IN
5  <  >  <=  >=               (left)
6  ESCAPE                     (right; postfix in LIKE expressions)
7  &  |  <<  >>               (left)
8  +  -                        (binary, left)
9  *  /  %                    (left)
10 ||  ->  ->>                (left)
11 COLLATE                    (left)
12 ~  and unary -  +          (right)
   (CAST, function calls, primaries bind tightest)
```

All binary levels are left-associative; `NOT`, `~`, unary `-`/`+` are
right-associative. `ON` is non-associative (it never appears between two
expressions — it starts join/upsert clauses).

So: `a + b * c` = `a + (b*c)`; `a || b COLLATE c` = `a || (b COLLATE c)`;
`a - b - c` = `(a-b)-c`; `NOT a AND b` = `(NOT a) AND b`.

Verified empirically (standard build):

* `NOT 1 = 2` = `NOT (1 = 2)` → 1 (NOT binds looser than `=`).
* `-1 || 2` = `(-1) || 2` → the *text* `'-12'` (unary minus binds tighter
  than `||` — the reference marks the unary rule `[BITNOT]`).
* `-1 & 1` = `(-1) & 1` → 1.
* `'aB' = 'ab' COLLATE NOCASE` = `'aB' = ('ab' COLLATE NOCASE)` → 1
  (COLLATE binds tighter than `=`).

Note the split at level 4/5: `= !=` binds *looser* than `< > <= >=`.

## Core rules

```ebnf
expr  ::= term
        | LP expr RP
        | idj                               ; bare name → ColumnRef (idj = ID|INDEXED|JOIN_KW)
        | nm DOT nm                          ; table.column
        | nm DOT nm DOT nm                   ; db.table.column
        | expr COLLATE ids
        | CAST LP expr AS typetoken RP
        | idj LP [STAR | [DISTINCT|ALL] nexprlist] RP
        | idj LP [STAR | [DISTINCT|ALL] nexprlist] ORDER BY sort-list RP
        | idj LP [STAR | [DISTINCT|ALL] nexprlist] RP filter-or-over
        | CTIME-KW                              ; CURRENT_DATE/TIME/TIMESTAMP
        | LP nexprlist COMMA expr RP            ; vector, see below
        | expr AND expr
        | expr OR expr
        | expr LT|GT|GE|LE expr
        | expr EQ|NE expr
        | expr BITAND|BITOR|LSHIFT|RSHIFT expr
        | expr PLUS|MINUS expr
        | expr STAR|SLASH|REM expr
        | expr CONCAT expr
        | expr [NOT] (LIKE|GLOB|REGEXP|MATCH) expr [ESCAPE expr]
        | expr ISNULL | expr NOTNULL | expr NOT NULL
        | expr IS expr | expr IS NOT expr
        | expr IS DISTINCT FROM expr | expr IS NOT DISTINCT FROM expr
        | NOT expr
        | BITNOT expr
        | PLUS expr | MINUS expr                ; unary
        | expr PTR expr                         ; arrow, see below
        | expr between-expr AND expr            ; BETWEEN
        | expr [NOT] IN in-rhs                  ; IN
        | LP select RP                          ; scalar subquery
        | EXISTS LP select RP
        | CASE [expr] {WHEN expr THEN expr} [ELSE expr] END
        | RAISE LP IGNORE RP                    ; triggers only
        | RAISE LP raisetype COMMA expr RP      ; triggers only

term  ::= INTEGER-literal | FLOAT-literal | QNUMBER-literal
        | string-literal
        | blob-literal
        | NULL
        | TRUE                                   ; 3.54 boolean literal: 1
        | FALSE                                  ; 3.54 boolean literal: 0
        | variable
        | CTIME-KW                              ; function-call form, no args
```

(`typetoken` is defined in [05-schema.md](05-schema.md); `window` and the
`WINDOW` clause in [03-select.md](03-select.md); `sort-list` below.)

## Notes per construct

### Column references
* `id` alone, `nm.nm`, `nm.nm.nm`. A string literal may stand in for any
  `nm` (e.g. `"my col"`, `"My Col"`).
* The parser does **not** resolve names to tables; `a.b` is an `Asterisk`-free
  `DotExpr` with two children; `a.b.c` is left-associative
  `a . (b . c)` in the reference grammar — we emit `DotExpr` chains with the
  written parts (up to three).

### Functions
* `idj ( arg-list )` where the name is an `idj` token (ID, INDEXED, or a
  join word) — keywords are allowed as names via fallback, e.g.
  `SELECT like(1)`, `SELECT cast(1 AS INT)` is the CAST form instead.
* Optional `DISTINCT` or `ALL` before the argument list (`ALL` is accepted
  and ignored, mirroring the reference `distinct` rule).
* `f()` — zero arguments — and `f(*)` — the star form (`count(*)`) — are
  distinct call shapes.
* `id( arg-list ORDER BY sort-list )` — ordered aggregate sugar.
* `id( arg-list ) WITHIN GROUP ( ORDER BY expr )` — ordered-set
  aggregate; **only in builds with `SQLITE_ENABLE_ORDERED_SET_AGGREGATES`
  (not the standard build)** — the standard reference rejects it with
  `near "(": syntax error` (verified). We follow the standard build and
  reject it too.

### LIKE family
* `expr [NOT] (LIKE|GLOB|REGEXP|MATCH) expr [ESCAPE expr]`.
* `NOT LIKE` etc. is a single operator; semantically SQLite rewrites
  `a NOT LIKE b` to `NOT (a LIKE b)`. The AST keeps the `not` flag.

### IS / ISNULL
* `expr IS expr` ≙ `IS NOT DISTINCT FROM`; `expr IS NOT expr` ≙
  `IS DISTINCT FROM` (both spellings accepted).
* `expr IS NULL` / `expr IS NOT NULL` are rewritten by the reference parser
  to `ISNULL` / `NOTNULL`; we keep the explicit form in the AST
  (`IsExpr` with a NULL literal) — semantics are identical.
* `expr ISNULL` and `expr NOTNULL` (and `expr NOT NULL`) are the postfix
  forms.

### BETWEEN
* `expr BETWEEN a AND b`; `NOT BETWEEN` supported; the inner `AND` is the
  BETWEEN's, not boolean AND (higher effective precedence within the
  BETWEEN production).

### IN
```ebnf
in-rhs ::= LP [expr-list] RP          ; expr-list may be empty → constant
        | LP select RP
        | nm dbnm [LP expr-list RP]   ; table name, optionally a table function
```
* Empty list: `x IN ()` ≙ false, `x NOT IN ()` ≙ true. We keep the empty
  list in the AST.
* Vector form: `(a, b) IN (1, 2), (3, 4)` — a vector on the LHS rewrites to
  a `VALUES` subquery in the reference parser; we keep the vector node and
  let lowering happen later.

### CASE
```ebnf
case-expr ::= CASE [operand] when-clause {when-clause} [ELSE expr] END
when-clause ::= WHEN expr THEN expr
```
At least one `WHEN` is required.

### Subqueries
* `( SELECT … )` is a scalar subquery expression.
* `EXISTS ( SELECT … )`.
* Correlation and scoping are not checked by the parser.

### CAST
* `CAST( expr AS typetoken )` where `typetoken` is: zero or more
  identifiers/strings, optionally followed by `( signed )` or
  `( signed, signed )`:

```ebnf
typetoken ::= [typename]
typename  ::= ids {ids}
signed    ::= [PLUS|MINUS] number
```

  The type name is kept as the raw text (SQLite is typeless).

### Vectors (row values)
* `( expr, expr, … )` in expression position is a **vector**
  (TK_VECTOR), distinct from a parenthesized single `expr`.
* A parenthesized single expression `(expr)` is **not** a vector — it is
  just grouping; a one-element vector `(a,)` is not representable.
* Vectors are legal in row-value `IN` (e.g. `(a, b) IN ((1, 2), (3, 4))`),
  comparisons, `VALUES`, and as the RHS of tuple assignment in
  `SET (a, b) = (x, y)` (the LHS there is an nm-list (`idlist`), the RHS a vector
  expression).

### Arrow operators
* `expr -> expr` and `expr -> > expr` (token `->`, `->>`): lexed as the
  `PTR` token. The reference grammar rewrites them to function calls
  `->(left, right)` / `->>(left, right)`. The AST keeps an `ArrowExpr`
  node (op, left, right); lowering to a call is a later stage.

### Unary
* `+`, `-`, `~`, `NOT`. `++a` folds; `--a` is a comment — the lexer
  disambiguates (`-` followed by `-` is always a comment).
* Unary minus binds tighter than `*`: `-a * b` = `(-a) * b`.
* `NOT` binds looser than `AND`'s neighbor: `NOT a AND b` = `(NOT a) AND b`.

### RAISE (trigger bodies only)
* `RAISE(IGNORE)` and `RAISE(ROLLBACK|ABORT|FAIL, message-expr)`.

### CURRENT_* 
* `CURRENT_DATE`, `CURRENT_TIME`, `CURRENT_TIMESTAMP` are zero-argument
  function calls (no parentheses).

## Filter / OVER clauses (windowed aggregate functions)

Attached to function calls:

```ebnf
filter-or-over ::= [FILTER LP WHERE expr RP] [OVER over-arg]
over-arg       ::= LP window RP | nm            ; named window
window         ::= [nm]                          ; optional base window name
                   [PARTITION BY nexprlist]
                   [ORDER BY sort-list]
                   [frame]
frame          ::= [range-or-rows frame-bound-s
                    [BETWEEN frame-bound-s AND frame-bound-e]]
                   [EXCLUDE exclude-target]
range-or-rows  ::= RANGE | ROWS | GROUPS
frame-bound-s  ::= frame-bound | UNBOUNDED PRECEDING
frame-bound-e  ::= frame-bound | UNBOUNDED FOLLOWING
frame-bound    ::= expr PRECEDING | expr FOLLOWING | CURRENT ROW
exclude-target ::= NO OTHERS | CURRENT ROW | GROUP | TIES
```

* Omitting the frame entirely means `RANGE BETWEEN UNBOUNDED PRECEDING
  AND CURRENT ROW` (the reference allocates exactly that).
* The `FILTER (WHERE expr)` clause applies only to aggregate functions.
* Both `FILTER` and `OVER` may appear; `FILTER` comes first.
* `WINDOW` definitions (the `WINDOW x AS ( … )` clause of SELECT) are
  specified in [03-select.md](03-select.md).

## sort-list (shared with ORDER BY)

```ebnf
sort-list   ::= sort-item {COMMA sort-item}
sort-item   ::= expr [ASC|DESC] [NULLS FIRST|NULLS LAST]
```

Used in: `ORDER BY`, index columns, `CREATE INDEX`, function
`ORDER BY`, `LIMIT`-less window frames, and upsert `ON CONFLICT (...)`.
