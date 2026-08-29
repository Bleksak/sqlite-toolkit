# Data-Modification Statements

`INSERT`, `REPLACE`, `UPDATE`, `DELETE`, including `RETURNING` and upsert.
All four may be prefixed by a `WITH` clause (CTEs) exactly as in
[03-select.md](03-select.md).

## Common pieces

```ebnf
or-conflict ::= [OR conflict-type]
conflict-type ::= ROLLBACK | ABORT | FAIL | IGNORE | REPLACE
xfullname   ::= nm [DOT nm] [AS nm]     ; target table, optionally db-qualified, with optional alias
```

`or-conflict` is an optional conflict-policy prefix for INSERT/UPDATE
(`REPLACE` is shorthand for `INSERT OR REPLACE`). The target table of
INSERT/UPDATE/DELETE is an `xfullname` — note the optional **`AS nm`
alias**: `INSERT INTO t AS x VALUES …`, `UPDATE t AS x SET …`, and
`DELETE FROM t AS x …` all parse (verified). The `AS` comes before the
column list: `INSERT INTO t AS x (a) VALUES …`.

```ebnf
returning ::= [RETURNING select-list]     ; select-list as in 03-select.md
```

`RETURNING` is accepted on INSERT, UPDATE, and DELETE.

## INSERT / REPLACE

```ebnf
insert        ::= [with] insert-cmd INTO xfullname [LP nm {COMMA nm} RP]
                 ( select upsert | DEFAULT VALUES returning )
insert-cmd    ::= INSERT [or-conflict] | REPLACE
insert-source ::= select                ; any select, incl. VALUES rows
upsert        ::= upsert-target upsert   ; targeted group recurses into a full upsert
               | ON CONFLICT DO NOTHING returning
               | ON CONFLICT DO UPDATE SET set-list [WHERE expr] returning
               | returning
               | ε
upsert-target ::= ON CONFLICT LP sort-list RP [WHERE expr]
                 ( DO UPDATE SET set-list [WHERE expr] | DO NOTHING )
returning     ::= ε | RETURNING select-list    ; select-list as in 03-select.md
```

* `xfullname` = `nm [DOT nm] [AS nm]` (see Common pieces).
* The column list is `nm` items (identifier or string), comma-separated.
* `insert-source`:
  * `select` — any select (VALUES rows are a select form; WITH is on the
    outside). Multi-row: `INSERT INTO t (a, b) VALUES (1, 2), (3, 4)` —
    `ON CONFLICT …` follows the *whole* VALUES list, and `RETURNING` is
    one clause for the statement.
  * `DEFAULT VALUES` — a distinct source form that takes **no upsert**:
    `INSERT … DEFAULT VALUES ON CONFLICT …` is a syntax error (verified);
    it does take `RETURNING`.
* **Upsert** (after a `select` source only):
  * The `ON CONFLICT (col, …)` target is a sort-list (each item may carry
    ASC/DESC/NULLS — kept verbatim).
  * The target clause is optional: `ON CONFLICT DO NOTHING` means "any
    conflict" — but a *target-less* group must be the **last** one. A
    further `ON CONFLICT` group may follow only a group that had an
    explicit `(col, …)` target (the reference `upsert` is recursive in
    exactly those alternatives). `ON CONFLICT DO NOTHING ON CONFLICT DO
    NOTHING` is a syntax error (verified).
  * `DO UPDATE SET set-list` may carry its own `WHERE` (applied to the
    update part).
  * `RETURNING` comes last, at most once.
* **Ambiguity**: in `INSERT INTO t SELECT … FROM a JOIN b ON CONFLICT …`,
  an `ON` after the join belongs to the JOIN (reference resolves the
  conflict in favor of the join). Workaround for real upserts: insert a
  `WHERE true` before `ON CONFLICT`. We parse the same way.

## UPDATE

```ebnf
update ::= [with] UPDATE [or-conflict] xfullname [indexed-opt]
           SET set-list
           [FROM seltab-list]
           [WHERE expr]
           [returning]
```

* `FROM` clause: `UPDATE t SET … FROM u, v WHERE …` (SQLite extension;
  accepted by the standard build).
* **`ORDER BY` / `LIMIT` are NOT accepted** on UPDATE in the standard
  build — the reference grammar gates them behind
  `SQLITE_ENABLE_UPDATE_DELETE_LIMIT` / `SQLITE_UDL_CAPABLE_PARSER`,
  neither of which the standard build defines; `UPDATE t SET a=1 LIMIT 1`
  is `near "LIMIT": syntax error` (verified).
* `set-list`:

```ebnf
set-list ::= set-item {COMMA set-item}
set-item ::= nm EQ expr
           | LP id-list RP EQ expr      ; tuple assignment: (a, b) = (x, y)
```

  The tuple form assigns from a vector expression (or subquery returning
  the columns); the LHS names must match in count (semantic).
* `xfullname` = `nm [DOT nm] [AS nm]` (see Common pieces).
* `indexed-opt` = `INDEXED BY name` | `NOT INDEXED`.

## DELETE

```ebnf
delete ::= [with] DELETE FROM xfullname [indexed-opt]
           [WHERE expr]
           [returning]
```

* **`ORDER BY` / `LIMIT` are NOT accepted** on DELETE either (same build
  gating as UPDATE — verified).
* No `FROM` clause.

## Notes

* `REPLACE` is not a separate AST kind — it is `INSERT` with
  `conflict = REPLACE`.
* `DEFAULT VALUES` produces a `DefaultValues` source node and takes
  `RETURNING` but no upsert.
* `RETURNING` appears at most once, at the end of the statement (after
  the upsert clauses, if any).
* Table and column names in all four statements accept the `nm` forms
  (identifier or string).
