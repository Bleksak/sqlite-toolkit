# Utility and Control Statements

Transactions, savepoints, `ATTACH` / `DETACH`, `PRAGMA`, `VACUUM`,
`REINDEX`, `ANALYZE`, `EXPLAIN`, and the top-level command structure.

## Top level

```ebnf
input    ::= ecmd {ecmd}
ecmd     ::= SEMI                    ; empty statement
           | [EXPLAIN [QUERY PLAN]] cmd SEMI
cmd      ::= <one of the statement forms in this document set>
```

(`cmd` includes `SELECT` / `VALUES` as full statements; the reference
splits `cmd` and `cmdx`, the latter adding select forms — irrelevant to
us, we have one dispatch.)

* Every statement ends with `;`. At end-of-input the parser appends a
  synthetic `;` before EOF (the reference driver does exactly this), so a
  final statement without a trailing semicolon parses fine — but only one.
* `;` alone is a valid (empty) statement.
* A script is a *list* of statements; the parser API parses one `cmd` at a
  time and returns it (the driver loops), so "multiple statements" is a
  driver concern, not a grammar one.
* `EXPLAIN` and `EXPLAIN QUERY PLAN` prefix any `cmd` and wrap it in an
  `Explain` node (`queryPlan: bool`). The explain output format is out of
  scope.

## Transactions

```ebnf
begin    ::= BEGIN [DEFERRED | IMMEDIATE | EXCLUSIVE] [TRANSACTION [nm]]
commit   ::= COMMIT [TRANSACTION [nm]] | END [TRANSACTION [nm]]
rollback ::= ROLLBACK [TRANSACTION [nm]]
```

* The optional transaction *name* (`BEGIN TRANSACTION mytx`) is accepted
  and stored but not checked.
* `END` is an alias for `COMMIT`.

## Savepoints

```ebnf
savepoint  ::= SAVEPOINT nm
release    ::= RELEASE [SAVEPOINT] nm
rollback-to ::= ROLLBACK [TRANSACTION] TO [SAVEPOINT] nm
```

## ATTACH / DETACH

```ebnf
attach ::= ATTACH [DATABASE] expr AS expr [KEY expr]
detach ::= DETACH [DATABASE] expr
```

* The filename and alias are **expressions** (typically string literals;
  parameters allowed). `AS` is required.
* `KEY expr` sets the encryption key (SQLCipher extension in the grammar).

## PRAGMA

```ebnf
pragma ::= PRAGMA nm dbnm-opt [pragma-arg]
dbnm-opt ::= | DOT nm
pragma-arg ::= EQ nmnum
            | LP nmnum RP
            | EQ minus-number
            | LP minus-number RP
nmnum  ::= [PLUS] number | nm | ON | DELETE | DEFAULT
minus-number ::= MINUS number
```

* The pragma name is a plain name; the argument is: `= value`,
  `(value)`, bare, or signed. `ON`/`DELETE`/`DEFAULT` may appear as
  argument words.
* `PRAGMA db.name = 5` targets another database.
* The argument is kept as an expression/word node; pragma *semantics* are
  out of scope.

## VACUUM

```ebnf
vacuum ::= VACUUM [nm] [INTO expr]
```

* `nm` names the database to vacuum; `INTO expr` writes to a file
  (expression, typically a string).

## REINDEX / ANALYZE

```ebnf
reindex ::= REINDEX | REINDEX nm dbnm-opt
analyze ::= ANALYZE | ANALYZE nm dbnm-opt
```

## StatementInterface inventory

For completeness, every `cmd` the parser must dispatch on:

| Group | Statements |
|---|---|
| Query | `SELECT …` (incl. `WITH`, compound, `VALUES`), `EXPLAIN [QUERY PLAN] …` |
| DML | `INSERT`, `REPLACE`, `UPDATE`, `DELETE` (all with optional `WITH`, `RETURNING`, upsert) |
| DDL | `CREATE [TEMP] TABLE`, `CREATE [TEMP] VIEW`, `CREATE [UNIQUE] INDEX`, `CREATE [TEMP] TRIGGER`, `CREATE [TEMP] VIRTUAL TABLE`, `DROP TABLE/INDEX/VIEW/TRIGGER`, `ALTER TABLE` |
| Txn | `BEGIN`, `COMMIT`/`END`, `ROLLBACK`, `SAVEPOINT`, `RELEASE`, `ROLLBACK … TO` |
| Utility | `ATTACH`, `DETACH`, `PRAGMA`, `VACUUM`, `REINDEX`, `ANALYZE` |

## Error message conventions

Match the reference where cheap:

* Unexpected token mid-statement: `near "<token>": syntax error`.
* EOF mid-statement (no closing token): `incomplete input`.
* Unknown table option in `CREATE TABLE`: `unknown table option: <name>`.
* Generated column with a bad trailing keyword: `error in generated column "<col>"`.

The `ParseError` carries `message`, `offset` (byte offset of the offending
token), and `token` (its text).
