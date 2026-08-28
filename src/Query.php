<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\AlterActionInterface;
use Bleksak\SqliteParser\Ast\AlterTable;
use Bleksak\SqliteParser\Ast\Analyze;
use Bleksak\SqliteParser\Ast\Attach;
use Bleksak\SqliteParser\Ast\Begin;
use Bleksak\SqliteParser\Ast\Commit;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\CreateIndex;
use Bleksak\SqliteParser\Ast\CreateTrigger;
use Bleksak\SqliteParser\Ast\CreateView;
use Bleksak\SqliteParser\Ast\CreateVirtualTable;
use Bleksak\SqliteParser\Ast\Detach;
use Bleksak\SqliteParser\Ast\Drop;
use Bleksak\SqliteParser\Ast\Enum\BeginMode;
use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Ast\Enum\DropKind;
use Bleksak\SqliteParser\Ast\Enum\TriggerTiming;
use Bleksak\SqliteParser\Ast\Explain;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Pragma;
use Bleksak\SqliteParser\Ast\Reindex;
use Bleksak\SqliteParser\Ast\ReleaseSavepoint;
use Bleksak\SqliteParser\Ast\Rollback;
use Bleksak\SqliteParser\Ast\Savepoint;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Ast\TriggerEvent;
use Bleksak\SqliteParser\Ast\Vacuum;
use Bleksak\SqliteParser\QueryBuilder\CreateTableBuilder;
use Bleksak\SqliteParser\QueryBuilder\DeleteBuilder;
use Bleksak\SqliteParser\QueryBuilder\InsertBuilder;
use Bleksak\SqliteParser\QueryBuilder\SelectBuilder;
use Bleksak\SqliteParser\QueryBuilder\UpdateBuilder;

/**
 * Entry point for building SQL statements.
 *
 * The five common statement types return fluent builders; everything
 * else is available as a one-shot method that returns the built
 * statement.
 *
 *   Query::select('a', 'b')
 *       ->from('t')
 *       ->where(col('a')->gt(1))
 *       ->toQuery();
 *
 *   Query::insertOrReplace('users')
 *       ->columns('id', 'name')
 *       ->values(1, 'Alice')
 *       ->build();
 */
final class Query
{
    private function __construct() {}

    /**
     * @param mixed ...$items
     */
    public static function select(mixed ...$items): SelectBuilder
    {
        return SelectBuilder::create(...$items);
    }

    public static function insert(
        string $table,
        ?string $db = null,
        ConflictPolicy|\Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind|null $policy = null,
    ): InsertBuilder {
        return InsertBuilder::create($table, $db, $policy);
    }

    /**
     * INSERT OR REPLACE.
     */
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
        ConflictPolicy|\Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind|null $policy = null,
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

    /**
     * @param list<string|Name> $columns
     */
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

        return \Bleksak\SqliteParser\Ast\Coerce::expr($where);
    }

    public static function createView(
        string $name,
        \Bleksak\SqliteParser\Ast\Select|SelectBuilder $select,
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

    /**
     * @param list<(AbstractAstNode&StatementInterface)|string> $body
     */
    public static function createTrigger(
        string $name,
        TriggerEvent $event,
        string $onTable,
        ?TriggerTiming $timing = null,
        ?string $db = null,
        bool $temp = false,
        bool $ifNotExists = false,
        bool $forEachRow = false,
        string|\Bleksak\SqliteParser\Ast\AbstractExpr|null $when = null,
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
        string|int|\Bleksak\SqliteParser\Ast\AbstractExpr|null $value = null,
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

    /**
     * EXPLAIN [QUERY PLAN] of a statement or SQL string.
     */
    public static function explain(
        (AbstractAstNode&StatementInterface)|string $statement,
        bool $queryPlan = false,
    ): Explain {
        return Explain::create(statement: $statement, queryPlan: $queryPlan);
    }
}
