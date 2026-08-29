# Schema (DDL) Statements

`CREATE TABLE / VIEW / INDEX / TRIGGER / VIRTUAL TABLE`, `DROP …`,
`ALTER TABLE`. All `CREATE` statements may be prefixed with
`TEMP`/`TEMPORARY` where noted and with `IF NOT EXISTS`.

```ebnf
create-kw   ::= CREATE
if-not-exists ::= [IF NOT EXISTS]
temp-kw     ::= [TEMP|TEMPORARY]
fullname    ::= nm | nm DOT nm           ; [db.]name, string names allowed
on-conflict ::= [ON CONFLICT conflict-type]
conflict-type ::= ROLLBACK | ABORT | FAIL | IGNORE | REPLACE
```

## CREATE TABLE

```ebnf
create-table ::= CREATE [temp-kw] TABLE [if-not-exists] fullname
                LP column-list [COMMA cons-list] RP
                [table-option {COMMA table-option}]
              | CREATE [temp-kw] TABLE [if-not-exists] fullname AS select

column-list   ::= column {COMMA column}
column        ::= nm typetoken [column-constraint {column-constraint}]
cons-list     ::= tcons {tcons-comma tcons}
tcons-comma   ::= COMMA | ε                    ; commas between constraints are OPTIONAL
tcons         ::= CONSTRAINT nm                 ; name-only entry (no-op)
                | table-constraint              ; see Table constraints below
table-option  ::= STRICT | WITHOUT nm           ; nm must be ROWID (checked)

typetoken     ::= [ids {ids} [LP signed [COMMA signed] RP]]
signed        ::= [PLUS|MINUS] number
```

* `typetoken` may be empty (a column may have no declared type). The type
  name is raw text (possibly several words, e.g. `DOUBLE PRECISION`,
  `VARCHAR(255)`, `DECIMAL(10, 2)`).
* `CREATE TABLE t AS SELECT …` — the body is a select; no column list.
* **Table options go outside the closing paren** (verified):
  `CREATE TABLE t (a INT) STRICT` and `CREATE TABLE t (a INT, b INT)
  STRICT, WITHOUT ROWID` parse. Multiple options are comma-separated:
  `STRICT, STRICT` parses; `STRICT WITHOUT ROWID` (no comma) is a syntax
  error. An unknown word there is a parse-time error (`unknown table
  option: <word>`); the same word *inside* the parens is just a column
  name (e.g. `(a INT, STRICT)` creates a column named `strict`).
* Columns come first, always comma-separated; **commas between table
  constraints are optional** (verified: `(a INT, PRIMARY KEY(a) UNIQUE(b))`
  parses). Columns cannot follow constraints. A bare `CONSTRAINT nm`
  entry (name only) is grammatically valid.

### Column constraints (in any order, any number)

```ebnf
column-constraint ::= [CONSTRAINT nm]
  (
      DEFAULT default-value
    | NULL [on-conflict]
    | NOT NULL [on-conflict]
    | PRIMARY KEY [ASC|DESC] [on-conflict] [AUTOINCREMENT]
    | UNIQUE [on-conflict]
    | CHECK LP expr RP
    | REFERENCES nm [LP id-list RP] [ref-args]
    | defer-subclause            ; applies to the pending REFERENCES FK
    | COLLATE ids
    | [GENERATED ALWAYS] AS LP expr RP [STORED | VIRTUAL]
  )

default-value ::= [PLUS|MINUS] term        ; ONE term — `DEFAULT 1+2` is a syntax error
                | LP expr RP               ; parenthesized full expression (must be constant: semantic)
                | id                       ; bare word (id = ID|INDEXED) → string value ('true'/'false' → 1/0)
ref-args      ::= [refarg {refarg}]
refarg        ::= MATCH nm
                | ON INSERT ref-action   ; accepted, no effect
                | ON DELETE ref-action
                | ON UPDATE ref-action
ref-action    ::= SET NULL | SET DEFAULT | CASCADE | RESTRICT | NO ACTION
defer-subclause ::= [DEFERRABLE] [INITIALLY DEFERRED | INITIALLY IMMEDIATE]
```

* `DEFERRABLE` / `INITIALLY …` on a column-level `REFERENCES` is **not**
  part of the REFERENCES production — it is a *separate* constraint entry
  that must follow the REFERENCES constraint with **no comma** between
  (verified: `REFERENCES s(id) DEFERRABLE INITIALLY DEFERRED` parses;
  with a comma it is a syntax error). It applies to the pending foreign
  key. Table-level `FOREIGN KEY` takes `defer-subclause` directly.
* `DEFAULT` may take a signed **term** (`DEFAULT -1`, `DEFAULT +1`), a
  **term** (`DEFAULT 5`, `DEFAULT 'x'`, `DEFAULT CURRENT_TIME`), a
  parenthesized **full expression** (`DEFAULT (a + 1)` — parses; "default
  value not constant" is a semantic error), or a **bare word** which
  becomes a string value with that word as content — except
  `DEFAULT true` / `DEFAULT false`, which become the integers 1 / 0.
  Note a bare word wins over a column reference: `DEFAULT abc` is the
  string `'abc'`, not column `abc`.
* `GENERATED ALWAYS AS (expr)` and the short form `AS (expr)` are
  equivalent (SQLite 3.31+). The optional trailing keyword is `STORED`
  (persistent) or `VIRTUAL` (default, recomputed); **any other word is a
  parse error** ("error in generated column") — verified: `MATERIALIZED`
  is rejected in 3.53/3.54.
* `AUTOINCREMENT` only after `PRIMARY KEY`.
* `NULL` alone is a (meaningless) constraint; accepted.
* `PRIMARY KEY` in column position may carry `ASC`/`DESC` (SQLite
  extension; DESC primary keys are allowed).

### Table constraints

```ebnf
constraint ::= [CONSTRAINT nm]
  (
      PRIMARY KEY LP sort-list [AUTOINCREMENT] RP [on-conflict]
    | UNIQUE LP sort-list RP [on-conflict]
    | CHECK LP expr RP [on-conflict]
    | FOREIGN KEY LP nm-list RP
        REFERENCES nm [LP nm-list RP] [ref-args] [defer-subclause]
  )
```

* `sort-list` items: `nm [COLLATE ids] [ASC|DESC]`.
* `AUTOINCREMENT` goes **inside** the parens after the column list:
  `PRIMARY KEY (id AUTOINCREMENT)` — `PRIMARY KEY (id) AUTOINCREMENT` is
  a syntax error (verified).
* `FOREIGN KEY (…) REFERENCES …` — the column lists are `nm` items (id or
  string). `COLLATE`/`ASC|DESC` on these names is a parse-time error
  (`syntax error after column name "…"`, same mechanism as CREATE VIEW —
  verified).

## CREATE VIEW

```ebnf
create-view ::= CREATE [temp-kw] VIEW [if-not-exists] fullname
               [LP nm {COMMA nm} RP]     ; optional column-name list
               AS select
```

* The reference grammar allows `COLLATE`/`ASC|DESC` per column name here
  (it reuses `eidlist`), but the action code rejects them with
  `syntax error after column name "…"` unless parsing a legacy schema —
  so the practical rule is bare `nm` items only (verified).
  The same mechanism applies to `FOREIGN KEY (…) REFERENCES …` column
  lists (see Table constraints): `nm` items only.

## CREATE INDEX

```ebnf
create-index ::= CREATE [UNIQUE] INDEX [if-not-exists] nm dbnm-opt
                 ON nm LP sort-list RP [WHERE expr]
```

* `dbnm-opt` = `DOT nm` (create the index in another database).
* Partial indexes: `WHERE expr` (parsed, not evaluated).
* `UNIQUE` maps to a conflict type of ABORT in the reference; we store
  `unique = true`.

## CREATE TRIGGER

```ebnf
create-trigger ::= CREATE [temp-kw] TRIGGER [if-not-exists] fullname
                   [BEFORE | AFTER | INSTEAD OF]
                   trigger-event
                   ON fullname
                   [FOR EACH ROW]
                   [WHEN expr]
                   BEGIN trigger-statement SEMI {trigger-statement SEMI} END

trigger-event   ::= INSERT | DELETE | UPDATE | UPDATE OF nm {COMMA nm}
trigger-statement ::= update-stmt | insert-stmt | delete-stmt | select-stmt
```

* The trigger *body* statements are restricted (reference `trigger_cmd`):
  * `UPDATE or-conflict fullname [tridxby] SET set-list [FROM seltab-list]
    [WHERE expr]` — no ORDER BY / LIMIT; `tridxby` below.
  * `insert_cmd INTO fullname [LP nm {COMMA nm} RP] select upsert` — a
    `select` source only; `DEFAULT VALUES` is a syntax error in a trigger
    body (verified).
  * `DELETE FROM fullname [tridxby] [WHERE expr]`.
  * `select` (any select, including compound).
  * `INDEXED BY` / `NOT INDEXED` inside a trigger body is a **parse
    error** in the reference ("the INDEXED BY clause is not allowed on
    UPDATE or DELETE statements in triggers"); we report it the same way.
* `INSTEAD OF` is for views (semantic).
* The `WHEN` clause and `FOR EACH ROW` are optional (default `BEFORE`,
  `FOR EACH ROW`).
* Trigger statements in the body may use `OLD.*` / `NEW.*` — parsed as
  ordinary dot expressions.
* Statements are `;`-separated and the **final `;` before `END` is
  required** (verified: omitting it is a syntax error).
* `RAISE(…)` is only meaningful in trigger bodies but is parsed anywhere
  an expression is (see expressions doc).

## CREATE VIRTUAL TABLE

```ebnf
create-vtab ::= CREATE [temp-kw] VIRTUAL TABLE [if-not-exists] fullname
                USING nm [LP vtab-args RP]
vtab-args   ::= opaque token stream (any tokens, nested parens balanced)
```

* The argument list is **opaque**: the reference passes the raw text to
  the module. We keep the raw token list (with positions) in the AST; we do
  not interpret it.
* The `USING nm` module name is a plain name.

## DROP

```ebnf
drop ::= DROP TABLE    [IF EXISTS] fullname
       | DROP INDEX    [IF EXISTS] fullname
       | DROP VIEW     [IF EXISTS] fullname
       | DROP TRIGGER  [IF EXISTS] fullname
```

## ALTER TABLE

```ebnf
alter-table ::= ALTER TABLE fullname
  (
      RENAME TO nm
    | ADD [COLUMN] nm typetoken [column-constraint {column-constraint}]
    | DROP [COLUMN] nm
    | RENAME [COLUMN] nm TO nm
    | DROP CONSTRAINT nm
    | ALTER [COLUMN] nm DROP NOT NULL
    | ALTER [COLUMN] nm SET NOT NULL [on-conflict]
    | ADD CONSTRAINT nm CHECK LP expr RP [on-conflict]
    | ADD CHECK LP expr RP [on-conflict]
  )
```

* `COLUMN` in ADD / DROP / RENAME / ALTER is optional (`kwcolumn_opt`);
  in `DROP CONSTRAINT` and `ADD CONSTRAINT` the keyword is required.
* The column constraints allowed in `ADD COLUMN` are the same
  `column-constraint` list (no `PRIMARY KEY`/`UNIQUE`/`REFERENCES` —
  those are rejected *semantically* by the engine; the grammar accepts and
  the engine refuses, so we parse them and let validation complain).
* Only `SET NOT NULL` exists — `SET NULL` is a syntax error in 3.54.0
  (verified).
