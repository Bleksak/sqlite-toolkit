# AST Design (PHP)

Namespace `Bleksak\SqliteParser\Ast`. Every node is a readonly PHP class
with public promoted properties. Every node — including names and
literals — records source spans:

```php
abstract readonly class AbstractAstNode
{
    public int $start;  // byte offset of first byte
    public int $end;    // offset one past last byte
}
```

Statements form the top of the tree; expressions are `AbstractExpr` subclasses.
Lists are plain `list` (array) properties, in source order.
A **nullable** list property means the whole construct may be absent from the
source (`null`); when present it always has at least one item, because the
grammar has no zero-item lists (`ctes`, `from`, `returning`, column lists,
`using`, …). Lists that *can* be empty are **non-nullable** (`upserts`,
`CreateVirtualTable::$args` — `USING f()` —, table `constraints`/`options`).
Never use `[]` as a sentinel for "absent".
Closed classification fields (`kind`, `type`, `mode`, `order`, `op`, …) are
string-backed enums in the `Ast\Enum` sub-namespace (`ConflictPolicyKind`, `SortOrder`,
`Distinct`, `JoinType`, `IsMode`, `CompoundOp`, `CurrentTimeKind`,
`CteMaterialized`, `FrameKind`, `FrameExclude`, `FrameBoundKind`, `LikeOp`);
their values are the historical lower-case strings.

## Shared building blocks

```php
final class Name extends AbstractExpr
{
    public readonly string $text;    // as written, unquoted for quoted forms
    public readonly bool $quoted;    // true if " ", ` `, [ ] or ' ' quoted
}

final class TypeName extends AbstractAstNode   // declared column type / CAST target
{
    public readonly string $raw;      // full type text, e.g. "VARCHAR(255)"
    public readonly ?int $precision;  // first number in ( n [, m] ), if any
    public readonly ?int $scale;      // second number, if any
}

final class ConflictPolicy extends AbstractAstNode
{   // ROLLBACK | ABORT | FAIL | IGNORE | REPLACE
    public readonly ConflictPolicyKind $kind;
}

final class SortItem extends AbstractAstNode
{
    public readonly AbstractExpr $expr;
    public readonly ?SortOrder $order;
    public readonly ?SortNulls $nulls;
}

final class Limit extends AbstractAstNode
{
    public readonly AbstractExpr $count;
    public readonly ?AbstractExpr $offset;    // from OFFSET or the second of "LIMIT a, b"
}

final class IndexHint extends AbstractAstNode
{
    public readonly bool $notIndexed;         // NOT INDEXED
    public readonly ?Name $name;              // INDEXED BY name
}

final class SelectItem extends AbstractAstNode
{
    public readonly ?AbstractExpr $expr;               // expression form
    public readonly ?Name $starTable;          // t.* form (expr is null)
    public readonly ?Name $alias;              // null = unaliased
}
// three shapes: expr, t.* (starTable), * (both null)

final class FromTerm extends AbstractAstNode
{
    public readonly FromSource $source;
    public readonly ?Name $alias;
    public readonly ?IndexHint $indexHint;
    public readonly ?Join $join;               // null for the first term
}

final class FromSource extends AbstractAstNode
{
    public readonly ?Name $name;               // table
    public readonly ?Name $db;                 // db.table
    public readonly list<AbstractExpr> $funcArgs;      // table-valued function args
    public readonly ?Select $select;           // subquery
    public readonly ?list<FromTerm> $parenTerms;  // ( t1 JOIN t2 … )
}
// exactly one of: name / select / parenTerms

final class Join extends AbstractAstNode
{
    public readonly JoinType $type;
                                    // | 'left' | 'right' | 'full'
    public readonly ?AbstractExpr $on;
    public readonly ?list<Name> $using;
}
```

## Statements

```php
interface StatementInterface extends AbstractAstNode {}

final class Explain implements StatementInterface
{
    public readonly bool $queryPlan;      // EXPLAIN QUERY PLAN
    public readonly StatementInterface $statement;
}
```

### Query

```php
final class Select implements StatementInterface
{
    public readonly ?list<Cte> $ctes;        // from WITH
    public readonly bool $recursive;       // WITH RECURSIVE
    public readonly SelectOpInterface $body;
}

final class Cte extends AbstractAstNode
{
    public readonly Name $name;
    public readonly ?list<Name> $columns;
    public readonly CteMaterialized $materialized;
    public readonly Select $select;
}

interface SelectOpInterface extends AbstractAstNode {}

final class SingleSelect implements SelectOpInterface
{
    public readonly Distinct $distinct;    // none | all | distinct
    public readonly list<SelectItem> $items;
    public readonly ?list<FromTerm> $from;
    public readonly ?AbstractExpr $where;
    public readonly list<AbstractExpr> $groupBy;
    public readonly ?AbstractExpr $having;
    public readonly list<WindowDefn> $window;
    public readonly list<SortItem> $orderBy;
    public readonly ?Limit $limit;
}

final class Values implements SelectOpInterface
{
    public readonly list<list<AbstractExpr>> $rows;
}

final class CompoundSelect implements SelectOpInterface
{
    public readonly SelectOpInterface $first;
    public readonly list<CompoundTerm> $terms;  // the rest, in order
}

final class CompoundTerm extends AbstractAstNode
{
    public readonly CompoundOp $op;
    public readonly SelectOpInterface $select;
}
```

### DML

```php
final class Insert implements StatementInterface
{
    public readonly ?list<Cte> $ctes;
    public readonly Name $table;
    public readonly ?Name $db;
    public readonly ?Name $alias;          // INSERT INTO t AS x … (xfullname)
    public readonly ?ConflictPolicy $policy;    // OR <type>; REPLACE sets it too
    public readonly ?list<Name> $columns;
    public readonly InsertSourceInterface $source;
    public readonly list<Upsert> $upserts;    // 0..n ON CONFLICT groups; >1 only if the first had a target
    public readonly ?list<SelectItem> $returning;    // RETURNING; null if absent (allowed on all sources)
}

interface InsertSourceInterface extends AbstractAstNode {}
final class ValuesSource implements InsertSourceInterface { public readonly list<list<AbstractExpr>> $rows; }
final class SelectSource implements InsertSourceInterface { public readonly Select $select; }
final class DefaultValues implements InsertSourceInterface {}

final class Upsert extends AbstractAstNode
{
    public readonly ?list<SortItem> $target;    // ON CONFLICT (cols)
    public readonly ?AbstractExpr $targetWhere;
    public readonly UpsertActionInterface $action;
}

interface UpsertActionInterface extends AbstractAstNode {}
final class DoNothing implements UpsertActionInterface {}
final class DoUpdate implements UpsertActionInterface
{
    public readonly list<SetItem> $sets;
    public readonly ?AbstractExpr $where;
}

final class Update implements StatementInterface
{
    public readonly ?list<Cte> $ctes;
    public readonly Name $table;
    public readonly ?Name $db;
    public readonly ?Name $alias;          // UPDATE t AS x SET … (xfullname)
    public readonly ?ConflictPolicy $policy;
    public readonly ?IndexHint $indexHint;
    public readonly list<SetItem> $sets;
    public readonly ?list<FromTerm> $from;
    public readonly ?AbstractExpr $where;
    public readonly ?list<SelectItem> $returning;
    // NOTE: no ORDER BY / LIMIT — not accepted by the standard build
}

final class SetItem extends AbstractAstNode
{
    public readonly list<Name> $columns;   // size 1, or tuple (a, b) = (…)
    public readonly AbstractExpr $value;
}

final class Delete implements StatementInterface
{
    public readonly ?list<Cte> $ctes;
    public readonly Name $table;
    public readonly ?Name $db;
    public readonly ?Name $alias;          // DELETE FROM t AS x … (xfullname)
    public readonly ?IndexHint $indexHint;
    public readonly ?AbstractExpr $where;
    public readonly ?list<SelectItem> $returning;
    // NOTE: no ORDER BY / LIMIT — not accepted by the standard build
}
```

### DDL

```php
final class CreateTable implements StatementInterface
{
    public readonly ?Name $db;
    public readonly Name $name;
    public readonly bool $temp;
    public readonly bool $ifNotExists;
    public readonly TableBodyInterface $body;
}

interface TableBodyInterface extends AbstractAstNode {}

final class ColumnListBody implements TableBodyInterface
{
    public readonly list<ColumnDef> $columns;
    public readonly list<TableConstraintInterface> $constraints;
    public readonly list<string> $options;   // 'strict' | 'without rowid'
}

final class AsSelectBody implements TableBodyInterface
{
    public readonly Select $select;
}

final class ColumnDef extends AbstractAstNode
{
    public readonly Name $name;
    public readonly TypeName $type;          // $raw = '' when undeclared
    public readonly list<ColumnConstraintInterface> $constraints;
}

interface ColumnConstraintInterface extends AbstractAstNode {}
final class ConstraintNamed extends AbstractAstNode
{   // [CONSTRAINT nm] wrapper
    public readonly Name $name;
    public readonly ColumnConstraintInterface $constraint;
}
final class DefaultConstraint extends AbstractAstNode
{
    public readonly AbstractExpr $value;             // bare id became StringLiteral
}
final class NullConstraint extends AbstractAstNode {}
final class NotNullConstraint extends AbstractAstNode
{
    public readonly ?ConflictPolicy $onConflict;
}
final class PrimaryKeyConstraint extends AbstractAstNode
{
    public readonly bool $desc;              // DESC (no order = false)
    public readonly ?ConflictPolicy $onConflict;
    public readonly bool $autoincrement;
}
final class UniqueConstraint extends AbstractAstNode
{
    public readonly ?ConflictPolicy $onConflict;
}
final class CheckConstraint extends AbstractAstNode
{
    public readonly AbstractExpr $expr;
}
final class ForeignKeyColumnConstraint extends AbstractAstNode
{
    public readonly Name $table;
    public readonly ?Name $db;
    public readonly ?list<Name> $refColumns;
    public readonly ?Name $match;
    public readonly ?ForeignKeyAction $onDelete;
    public readonly ?ForeignKeyAction $onUpdate;
    public readonly bool $deferrable;
    public readonly bool $initiallyDeferred;
}
final class CollateConstraint extends AbstractAstNode
{
    public readonly Name $collation;
}
final class GeneratedColumnConstraint extends AbstractAstNode
{
    public readonly AbstractExpr $expr;
    public readonly bool $stored;            // true = STORED, false = VIRTUAL
}

interface TableConstraintInterface extends AbstractAstNode {}
final class ConstraintNamedTable extends AbstractAstNode
{   // name-only entry (no constraint body): $constraint is null
    public readonly Name $name;
    public readonly ?TableConstraintInterface $constraint;
}
final class PrimaryKeyTableConstraint extends AbstractAstNode
{
    public readonly list<SortItem> $columns;
    public readonly bool $autoincrement;
    public readonly ?ConflictPolicy $onConflict;
}
final class UniqueTableConstraint extends AbstractAstNode
{
    public readonly list<SortItem> $columns;
    public readonly ?ConflictPolicy $onConflict;
}
final class CheckTableConstraint extends AbstractAstNode
{
    public readonly AbstractExpr $expr;
    public readonly ?ConflictPolicy $onConflict;
}
final class ForeignKeyTableConstraint extends AbstractAstNode
{
    public readonly list<Name> $columns;
    public readonly Name $table;
    public readonly ?Name $db;
    public readonly ?list<Name> $refColumns;
    public readonly ?Name $match;
    public readonly ?ForeignKeyAction $onDelete;
    public readonly ?ForeignKeyAction $onUpdate;
    public readonly bool $deferrable;
    public readonly bool $initiallyDeferred;
}
final class ForeignKeyAction extends AbstractAstNode
{
    public readonly ForeignKeyActionKind $kind;  // set null | set default | cascade | restrict | no action
}

final class CreateIndex implements StatementInterface
{
    public readonly ?Name $db;
    public readonly Name $name;
    public readonly bool $unique;
    public readonly bool $ifNotExists;
    public readonly Name $table;
    public readonly list<SortItem> $columns;
    public readonly ?AbstractExpr $where;
}

final class CreateView implements StatementInterface
{
    public readonly ?Name $db;
    public readonly Name $name;
    public readonly bool $temp;
    public readonly bool $ifNotExists;
    public readonly ?list<Name> $columns;
    public readonly Select $select;
}

final class CreateTrigger implements StatementInterface
{
    public readonly ?Name $db;
    public readonly Name $name;
    public readonly bool $temp;
    public readonly bool $ifNotExists;
    public readonly ?TriggerTiming $timing;     // before | after | instead of | null
    public readonly TriggerEvent $event;
    public readonly Name $onTable;
    public readonly ?Name $onTableDb;
    public readonly bool $forEachRow;    // default true even when omitted
    public readonly ?AbstractExpr $when;
    public readonly list<StatementInterface> $body;   // Update/Insert/Delete/Select
}

final class TriggerEvent extends AbstractAstNode
{
    public readonly TriggerEventKind $kind;  // insert | delete | update
    public readonly ?list<Name> $columns;   // UPDATE OF a, b
}

final class CreateVirtualTable implements StatementInterface
{
    public readonly ?Name $db;
    public readonly Name $name;
    public readonly bool $temp;
    public readonly bool $ifNotExists;
    public readonly Name $module;
    public readonly list<Token> $args;   // opaque token stream, as written
}

final class Drop implements StatementInterface
{
    public readonly DropKind $kind;      // table | index | view | trigger
    public readonly Name $name;
    public readonly ?Name $db;
    public readonly bool $ifExists;
}

final class AlterTable implements StatementInterface
{
    public readonly Name $table;
    public readonly ?Name $db;
    public readonly AlterActionInterface $action;
}

interface AlterActionInterface extends AbstractAstNode {}
final class RenameTableAction implements AlterAction { public readonly Name $newName; }
final class AddColumnAction implements AlterAction { public readonly ColumnDef $column; }
final class DropColumnAction implements AlterAction { public readonly Name $column; }
final class RenameColumnAction implements AlterActionInterface
{
    public readonly Name $oldName;
    public readonly Name $newName;
}
final class DropConstraintAction implements AlterAction { public readonly Name $name; }
final class AlterColumnNullAction implements AlterActionInterface
{
    public readonly Name $column;
    public readonly bool $notNull;       // true = SET NOT NULL, false = DROP NOT NULL
    public readonly ?ConflictPolicy $onConflict;    // SET NOT NULL only
}
final class AddCheckAction implements AlterActionInterface
{
    public readonly ?Name $name;
    public readonly AbstractExpr $expr;
    public readonly ?ConflictPolicy $onConflict;
}
```

### Utility

```php
final class Begin implements StatementInterface
{
    public readonly string $mode;        // 'deferred' | 'immediate' | 'exclusive'
    public readonly ?Name $name;         // BEGIN TRANSACTION nm (accepted, unchecked)
}
final class Commit implements StatementInterface { public readonly ?Name $name; }   // COMMIT [TRANSACTION] [nm]
final class Rollback implements StatementInterface { public readonly ?Name $name; } // ROLLBACK [TRANSACTION] [nm]
final class Savepoint implements StatementInterface { public readonly Name $name; }
final class ReleaseSavepoint implements StatementInterface { public readonly Name $name; }
final class RollbackTo implements StatementInterface { public readonly Name $name; }

final class Attach implements StatementInterface
{
    public readonly AbstractExpr $filename;
    public readonly AbstractExpr $alias;         // string literal or id
    public readonly ?AbstractExpr $key;
}
final class Detach implements StatementInterface { public readonly AbstractExpr $name; }

final class Pragma implements StatementInterface
{
    public readonly Name $name;
    public readonly ?Name $db;
    public readonly ?AbstractExpr $value;        // numeric form; null = getter or word form
    public readonly ?string $word;       // bare-word value: ON / DELETE / DEFAULT
                                         // or a plain word like WAL (→ string value)
}

final class Vacuum implements StatementInterface
{
    public readonly ?Name $db;
    public readonly ?AbstractExpr $into;
}
final class Reindex implements StatementInterface
{
    public readonly ?Name $name;
    public readonly ?Name $db;
}
final class Analyze implements StatementInterface
{
    public readonly ?Name $name;
    public readonly ?Name $db;
}
```

## Expressions

```php
abstract class AbstractExpr extends AbstractAstNode {}

// literals
final class IntegerLiteral extends AbstractExpr { public readonly string $value; }   // decimal text, separators stripped
final class FloatLiteral extends AbstractExpr   { public readonly string $value; }   // text, separators stripped
final class StringLiteral extends AbstractExpr  { public readonly string $value; }   // decoded ('' → ')
final class BlobLiteral extends AbstractExpr    { public readonly string $hex; }     // raw hex, no 0x/quotes
final class Parameter extends AbstractExpr
{
    public readonly string $prefix;      // '?' ':' '@' '$' '#'
    public readonly string $name;        // '' for bare ?, digits for ?N
    public readonly ?int $index;         // assigned by the parser, 1-based
}
final class CurrentTime extends AbstractExpr
{
    public readonly CurrentTimeKind $kind;
}

// names and calls
final class DotPath extends AbstractExpr
{
    public readonly list<Name> $parts;   // 1..3: col / table.col / db.table.col
}
final class Call extends AbstractExpr
{
    public readonly Name $name;
    public readonly list<AbstractExpr> $args;    // empty for f()
    public readonly bool $star;          // f(*)
    public readonly ?Distinct $distinct;
    public readonly ?list<SortItem> $orderBy;  // f(args ORDER BY …)
    public readonly ?AbstractExpr $filter;       // FILTER (WHERE e)
    public readonly ?WindowRef $window;  // OVER …
}
final class WindowRef extends AbstractAstNode
{
    public readonly ?WindowSpec $spec;   // OVER ( … )
    public readonly ?Name $name;         // OVER name — exactly one set
}
final class WindowDefn extends AbstractAstNode
{
    public readonly Name $name;
    public readonly WindowSpec $spec;
}
final class WindowSpec extends AbstractAstNode
{
    public readonly ?Name $base;
    public readonly list<AbstractExpr> $partitionBy;
    public readonly list<SortItem> $orderBy;
    public readonly ?Frame $frame;
}
final class Frame extends AbstractAstNode
{
    public readonly ?FrameKind $kind;       // default range
    public readonly FrameBound $start;
    public readonly ?FrameBound $end;    // null → CURRENT ROW
    public readonly ?FrameExclude $exclude;
}
final class FrameBound extends AbstractAstNode
{
    public readonly FrameBoundKind $kind;
    public readonly ?AbstractExpr $expr;
}

final class Cast extends AbstractExpr
{
    public readonly AbstractExpr $expr;
    public readonly TypeName $type;
}
final class CollateExpr extends AbstractExpr
{
    public readonly AbstractExpr $expr;
    public readonly Name $collation;
}
final class Vector extends AbstractExpr
{
    public readonly list<AbstractExpr> $items;   // size ≥ 2
}

// operators
final class UnaryExpr extends AbstractExpr
{
    public readonly string $op;          // '+' | '-' | '~' | 'not'
    public readonly AbstractExpr $operand;
}
final class BinaryExpr extends AbstractExpr
{
    public readonly string $op;          // 'and' | 'or' | '=' | '!=' | '<' | '>' |
                                         // '<=' | '>=' | '+' | '-' | '*' | '/' | '%'
                                         // | '||' | '&' | '|' | '<<' | '>>' | '->' | '->>'
    public readonly AbstractExpr $left;
    public readonly AbstractExpr $right;
}
final class LikeExpr extends AbstractExpr
{
    public readonly AbstractExpr $left;
    public readonly AbstractExpr $right;
    public readonly LikeOp $op;
    public readonly bool $not;
    public readonly ?AbstractExpr $escape;
}
final class BetweenExpr extends AbstractExpr
{
    public readonly AbstractExpr $expr;
    public readonly AbstractExpr $low;
    public readonly AbstractExpr $high;
    public readonly bool $not;
}
final class InExpr extends AbstractExpr
{
    public readonly AbstractExpr $expr;          // may be a Vector
    public readonly InRhsInterface $rhs;
    public readonly bool $not;
}
interface InRhsInterface extends AbstractAstNode {}
final class InList extends InRhsInterface   { public readonly list<AbstractExpr> $items; }
final class InSelect extends InRhsInterface { public readonly Select $select; }
final class InTable extends InRhsInterface
{
    public readonly Name $name;
    public readonly ?Name $db;
    public readonly list<AbstractExpr> $funcArgs;
}
final class IsExpr extends AbstractExpr
{
    public readonly AbstractExpr $left;
    public readonly ?AbstractExpr $right;        // null for ISNULL / NOTNULL forms
    public readonly IsMode $mode;
}
final class Exists extends AbstractExpr { public readonly Select $select; }
final class Subquery extends AbstractExpr { public readonly Select $select; }
final class Star extends AbstractExpr {}          // the * in SELECT * / f(*)

final class CaseExpr extends AbstractExpr
{
    public readonly ?AbstractExpr $operand;
    public readonly list<When> $whens;   // size ≥ 1
    public readonly ?AbstractExpr $elseExpr;
}
final class When extends AbstractAstNode
{
    public readonly AbstractExpr $cond;
    public readonly AbstractExpr $result;
}
final class Raise extends AbstractExpr
{
    public readonly string $mode;        // 'ignore' | 'rollback' | 'abort' | 'fail'
    public readonly ?AbstractExpr $message;
}
```

## Parser API (for reference)

```php
final class Parser
{
    public function parseStatement(string $sql): StatementInterface;   // one cmd (trailing ; optional)
    public function parseScript(string $sql): list<StatementInterface>; // all cmds, empty ones skipped
    public function getParameters(): list<Parameter>;          // in first-appearance order
}
```

* `parseStatement` consumes a single command plus its terminating `;`
  (synthesized at EOF, as the reference driver does) and throws `ParseError`
  on the first problem.
* `parseScript` splits on statement boundaries; a bare `;` yields nothing.
* Parameter indices: the parser assigns 1-based indices in order of first
  appearance while parsing; `?` counts as `?1`-style (anonymous, index
  auto-assigned), `:n`/`@n`/`$n`/`#n` keep their spelling as `name`, and
  `?N` keeps `N` when `N ≥ 1` is consistent.

## Design notes

* No node exists for grammar-only sugar: `distinct`, `orconf`, `as`, etc.
  are fields, not nodes.
* `Name` keeps `$text` *as written* after unquoting (a bare keyword used as
  a name keeps its original case; a quoted name keeps its exact case).
* Integer/float literals keep their decimal text (separators stripped) so
  values above 2⁵³ or 2⁶³ are lossless; consumers cast.
* Trigger bodies reuse the regular `Update` / `Insert` / `Delete` /
  `Select` nodes; the `INDEXED BY` restriction is a parse error, so the
  shape is identical.
* `Token` (used by `CreateVirtualTable::$args`) is the lexer's public token
  shape: `kind`, `text`, `start`, `end`.
