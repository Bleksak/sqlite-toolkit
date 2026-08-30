<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\AlterActionInterface;
use Bleksak\SqliteToolkit\Ast\AlterTable;
use Bleksak\SqliteToolkit\Ast\Analyze;
use Bleksak\SqliteToolkit\Ast\Attach;
use Bleksak\SqliteToolkit\Ast\Begin;
use Bleksak\SqliteToolkit\Ast\Commit;
use Bleksak\SqliteToolkit\Ast\ConflictPolicy;
use Bleksak\SqliteToolkit\Ast\CreateIndex;
use Bleksak\SqliteToolkit\Ast\CreateTrigger;
use Bleksak\SqliteToolkit\Ast\CreateView;
use Bleksak\SqliteToolkit\Ast\CreateVirtualTable;
use Bleksak\SqliteToolkit\Ast\Detach;
use Bleksak\SqliteToolkit\Ast\Drop;
use Bleksak\SqliteToolkit\Ast\Enum\BeginMode;
use Bleksak\SqliteToolkit\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteToolkit\Ast\Enum\DropKind;
use Bleksak\SqliteToolkit\Ast\Enum\TriggerTiming;
use Bleksak\SqliteToolkit\Ast\Explain;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\Pragma;
use Bleksak\SqliteToolkit\Ast\Reindex;
use Bleksak\SqliteToolkit\Ast\ReleaseSavepoint;
use Bleksak\SqliteToolkit\Ast\Rollback;
use Bleksak\SqliteToolkit\Ast\Savepoint;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Ast\TriggerEvent;
use Bleksak\SqliteToolkit\Ast\Vacuum;
use Bleksak\SqliteToolkit\QueryBuilder\CreateTableBuilder;
use Bleksak\SqliteToolkit\QueryBuilder\DeleteBuilder;
use Bleksak\SqliteToolkit\QueryBuilder\InsertBuilder;
use Bleksak\SqliteToolkit\QueryBuilder\SelectBuilder;
use Bleksak\SqliteToolkit\QueryBuilder\UpdateBuilder;

final class Query
{
    private function __construct() {}

    /** @param mixed ...$items */
    public static function select(mixed ...$items): SelectBuilder
    {
        return SelectBuilder::create(...$items);
    }

    public static function insert(
        string $table,
        ?string $db = null,
        ConflictPolicy|\Bleksak\SqliteToolkit\Ast\Enum\ConflictPolicyKind|null $policy = null,
    ): InsertBuilder {
        return InsertBuilder::create($table, $db, $policy);
    }

    public static function insertOrReplace(
        string $table,
        ?string $db = null,
    ): InsertBuilder {
        return InsertBuilder::create(
            $table,
            $db,
            ConflictPolicy::create(ConflictPolicyKind::Replace),
        );
    }

    public static function update(
        string $table,
        ?string $db = null,
        ?string $alias = null,
        ConflictPolicy|\Bleksak\SqliteToolkit\Ast\Enum\ConflictPolicyKind|null $policy = null,
    ): UpdateBuilder {
        return UpdateBuilder::create($table, $db, $alias, $policy);
    }

    public static function delete(
        string $table,
        ?string $db = null,
        ?string $alias = null,
    ): DeleteBuilder {
        return DeleteBuilder::create($table, $db, $alias);
    }

    public static function createTable(
        string $name,
        ?string $db = null,
        bool $temp = false,
        bool $ifNotExists = false,
    ): CreateTableBuilder {
        return CreateTableBuilder::create($name, $db, $temp, $ifNotExists);
    }

    /** @param list<string|Name> $columns */
    public static function createIndex(
        string $name,
        string $table,
        array $columns,
        ?string $db = null,
        bool $unique = false,
        bool $ifNotExists = false,
        string|AbstractExpr|QueryBuilder\Expression|null $where = null,
    ): CreateIndex {
        $whereExpr = self::whereExpr($where);

        return CreateIndex::create(
            name: $name,
            table: $table,
            db: $db,
            unique: $unique,
            ifNotExists: $ifNotExists,
            columns: $columns,
            where: $whereExpr,
        );
    }

    private static function whereExpr(string|AbstractExpr|QueryBuilder\Expression|null $where): ?AbstractExpr
    {
        if ($where === null) {
            return null;
        }
        if ($where instanceof QueryBuilder\Expression) {
            return $where->expr;
        }

        return \Bleksak\SqliteToolkit\Ast\Coerce::expr($where);
    }

    public static function createView(
        string $name,
        \Bleksak\SqliteToolkit\Ast\Select|SelectBuilder $select,
        ?string $db = null,
        bool $temp = false,
        bool $ifNotExists = false,
    ): CreateView {
        return CreateView::create(
            name: $name,
            select: $select instanceof SelectBuilder
                ? $select->toSelect()
                : $select,
            db: $db,
            temp: $temp,
            ifNotExists: $ifNotExists,
        );
    }

    public static function createVirtualTable(
        string $name,
        string $module,
        ?string $db = null,
        bool $temp = false,
        bool $ifNotExists = false,
    ): CreateVirtualTable {
        return CreateVirtualTable::create(
            name: $name,
            module: $module,
            db: $db,
            temp: $temp,
            ifNotExists: $ifNotExists,
        );
    }

    /** @param list<(AbstractAstNode&StatementInterface)|string> $body */
    public static function createTrigger(
        string $name,
        TriggerEvent $event,
        string $onTable,
        ?TriggerTiming $timing = null,
        ?string $db = null,
        bool $temp = false,
        bool $ifNotExists = false,
        bool $forEachRow = false,
        string|\Bleksak\SqliteToolkit\Ast\AbstractExpr|null $when = null,
        array $body = [],
    ): CreateTrigger {
        return CreateTrigger::create(
            name: $name,
            event: $event,
            onTable: $onTable,
            db: $db,
            temp: $temp,
            ifNotExists: $ifNotExists,
            timing: $timing,
            forEachRow: $forEachRow,
            when: $when,
            body: $body,
        );
    }

    public static function alterTable(
        string $table,
        AlterActionInterface $action,
        ?string $db = null,
    ): AlterTable {
        return AlterTable::create(table: $table, action: $action, db: $db);
    }

    public static function drop(
        DropKind $kind,
        string $name,
        ?string $db = null,
        bool $ifExists = false,
    ): Drop {
        return Drop::create(
            kind: $kind,
            name: $name,
            db: $db,
            ifExists: $ifExists,
        );
    }

    public static function pragma(
        string $name,
        string|int|\Bleksak\SqliteToolkit\Ast\AbstractExpr|null $value = null,
        ?string $db = null,
    ): Pragma {
        return Pragma::create(name: $name, db: $db, value: $value);
    }

    public static function vacuum(?string $db = null): Vacuum
    {
        return Vacuum::create(db: $db);
    }

    public static function analyze(
        ?string $name = null,
        ?string $db = null,
    ): Analyze {
        return Analyze::create(name: $name, db: $db);
    }

    public static function reindex(
        ?string $name = null,
        ?string $db = null,
    ): Reindex {
        return Reindex::create(name: $name, db: $db);
    }

    public static function attach(string $filename, string $alias): Attach
    {
        return Attach::create(filename: $filename, alias: $alias);
    }

    public static function detach(string $db): Detach
    {
        return Detach::create(name: $db);
    }

    public static function begin(
        BeginMode $mode = BeginMode::Deferred,
        ?string $name = null,
    ): Begin {
        return Begin::create(mode: $mode, name: $name);
    }

    public static function commit(?string $name = null): Commit
    {
        return Commit::create(name: $name);
    }

    public static function rollback(?string $name = null): Rollback
    {
        return Rollback::create(name: $name);
    }

    public static function savepoint(string $name): Savepoint
    {
        return Savepoint::create(name: $name);
    }

    public static function releaseSavepoint(string $name): ReleaseSavepoint
    {
        return ReleaseSavepoint::create(name: $name);
    }

    public static function explain(
        (AbstractAstNode&StatementInterface)|string $statement,
        bool $queryPlan = false,
    ): Explain {
        return Explain::create(statement: $statement, queryPlan: $queryPlan);
    }
}
