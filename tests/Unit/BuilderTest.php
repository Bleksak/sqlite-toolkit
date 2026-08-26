<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Tests;

use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Ast\Enum\DropKind;
use Bleksak\SqliteParser\Ast\Enum\ForeignKeyActionKind;
use Bleksak\SqliteParser\Ast\Enum\FrameBoundKind;
use Bleksak\SqliteParser\Ast\Enum\FrameKind;
use Bleksak\SqliteParser\Ast\Frame;
use Bleksak\SqliteParser\Ast\FrameBound;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Ast\WindowSpec;
use Bleksak\SqliteParser\Parser;
use Bleksak\SqliteParser\Query;
use PHPUnit\Framework\TestCase;

use function Bleksak\SqliteParser\call;
use function Bleksak\SqliteParser\col;
use function Bleksak\SqliteParser\excluded;
use function Bleksak\SqliteParser\lit;

final class BuilderTest extends TestCase
{
    private Parser $parser;

    #[\Override]
    protected function setUp(): void
    {
        $this->parser = new Parser();
    }

    /**
     * The built statement must round-trip: render, re-parse, render — and
     * match the canonical rendering of the reference SQL.
     */
    private function assertSameQuery(
        string $referenceSql,
        StatementInterface $built,
    ): void {
        $builtQuery = $built->toQuery();
        $rebuilt = $this->parser->parseStatement($builtQuery);

        self::assertSame(
            $this->parser->parseStatement($referenceSql)->toQuery(),
            $rebuilt->toQuery(),
            "built SQL differs from reference\n--- built ---\n{$builtQuery}",
        );
    }

    public function testSelectWithCteJoinsAndLimit(): void
    {
        $reference = <<<'SQL'
            WITH recent AS (SELECT user_id, max(created_at) AS last FROM orders GROUP BY user_id)
            SELECT u.id, u.name, r.last FROM users u
            INNER JOIN recent r ON r.user_id = u.id
            WHERE u.active = 1 ORDER BY u.id DESC LIMIT 10 OFFSET 20
            SQL;

        $builder = Query::select(col('u.id'), col('u.name'), col('r.last'))
            ->cte(
                'recent',
                Query::select(
                    col('user_id'),
                    call('max', col('created_at'))->as('last'),
                )
                    ->from('orders')
                    ->groupBy('user_id'),
            )
            ->from('users', 'u')
            ->join('recent', 'r', on: col('r.user_id')->eq(col('u.id')))
            ->where(col('u.active')->eq(1))
            ->orderByDesc(col('u.id'))
            ->limit(10, 20);

        $this->assertSameQuery($reference, $builder->build());
    }

    public function testRecursiveCte(): void
    {
        $reference = <<<'SQL'
            WITH RECURSIVE t (n) AS (SELECT 1 UNION ALL SELECT n + 1 FROM t WHERE n < 5)
            SELECT * FROM t
            SQL;

        $cte = Query::select(1)->unionAll(
            Query::select(col('n')->plus(1))->from('t')->where(col('n')->lt(5)),
        );

        $builder = Query::select('*')->from('t')->cte(
            't',
            $cte,
            columns: ['n'],
            recursive: true,
        );

        $this->assertSameQuery($reference, $builder->build());
    }

    public function testWindowFunctionsWithFrame(): void
    {
        $reference = <<<'SQL'
            SELECT a, sum(x) OVER (PARTITION BY a ORDER BY b ROWS BETWEEN 1 PRECEDING AND CURRENT ROW) AS s
            FROM t
            SQL;

        $spec = WindowSpec::create(
            partitionBy: ['a'],
            orderBy: [SortItem::create('b')],
            frame: Frame::create(
                kind: FrameKind::Rows,
                start: FrameBound::create(FrameBoundKind::ExprPreceding, 1),
                end: FrameBound::create(FrameBoundKind::CurrentRow),
            ),
        );

        $builder = Query::select(
            col('a'),
            call('sum', col('x'))->over($spec)->as('s'),
        )->from('t');

        $this->assertSameQuery($reference, $builder->build());
    }

    public function testInsertOrReplaceWithUpsert(): void
    {
        $reference = <<<'SQL'
            INSERT OR REPLACE INTO users (id, name)
            VALUES (1, 'Alice'), (2, 'Bob')
            ON CONFLICT (name) DO UPDATE SET name = excluded.name WHERE excluded.name != ''
            RETURNING id, name
            SQL;

        $builder = Query::insertOrReplace('users')
            ->columns('id', 'name')
            ->values(1, 'Alice')
            ->values(2, 'Bob')
            ->doUpdate(
                ['name' => excluded('name')],
                target: ['name'],
                where: excluded('name')->ne(lit('')),
            )
            ->returning('id', 'name');

        $this->assertSameQuery($reference, $builder->build());
    }

    public function testInsertSelectWithPolicy(): void
    {
        $reference = <<<'SQL'
            INSERT OR IGNORE INTO audit (id, user) SELECT id, user FROM staging WHERE user IS NOT NULL
            SQL;

        $builder = Query::insert('audit', policy: ConflictPolicyKind::Ignore)
            ->columns('id', 'user')
            ->select(
                Query::select('id', 'user')
                    ->from('staging')
                    ->where(col('user')->isNotNull()),
            );

        $this->assertSameQuery($reference, $builder->build());
    }

    public function testUpdateWithFrom(): void
    {
        $reference = <<<'SQL'
            UPDATE orders SET status = 'shipped', total = total * 1.1 WHERE status = 'pending'
            SQL;

        $builder = Query::update('orders')->set([
            'status' => 'shipped',
            'total' => col('total')->times(1.1),
        ])->where(col('status')->eq('pending'));

        $this->assertSameQuery($reference, $builder->build());
    }

    public function testDeleteWithInAndReturning(): void
    {
        $reference = <<<'SQL'
            DELETE FROM orders WHERE id IN (1, 2, 3) RETURNING id
            SQL;

        $builder = Query::delete('orders')
            ->where(col('id')->in([1, 2, 3]))
            ->returning('id');

        $this->assertSameQuery($reference, $builder->build());
    }

    public function testCreateTableWithConstraints(): void
    {
        $reference = <<<'SQL'
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL UNIQUE,
                email TEXT NOT NULL UNIQUE,
                CHECK (length(name) > 0),
                FOREIGN KEY (org_id) REFERENCES orgs (id) ON DELETE CASCADE
            ) STRICT
            SQL;

        $builder = Query::createTable('users', ifNotExists: true)
            ->column('id', 'INTEGER', primaryKey: true, autoincrement: true)
            ->column('name', 'TEXT', notNull: true, unique: true)
            ->column('email', 'TEXT', notNull: true, unique: true)
            ->check('length(name) > 0')
            ->foreignKey(
                ['org_id'],
                'orgs',
                ['id'],
                onDelete: ForeignKeyActionKind::Cascade,
            )
            ->strict();

        $this->assertSameQuery($reference, $builder->build());
    }

    public function testOneShotStatements(): void
    {
        $this->assertSameQuery(
            'CREATE INDEX IF NOT EXISTS idx_users_email ON users (email) WHERE deleted_at IS NULL',
            Query::createIndex(
                'idx_users_email',
                'users',
                ['email'],
                ifNotExists: true,
                where: col('deleted_at')->isNull(),
            ),
        );

        $this->assertSameQuery('CREATE VIEW active_users AS SELECT * FROM users WHERE active = 1', Query::createView(
            'active_users',
            Query::select('*')->from('users')->where(col('active')->eq(1)),
        ));

        $this->assertSameQuery('DROP TABLE IF EXISTS users', Query::drop(
            DropKind::Table,
            'users',
            ifExists: true,
        ));

        $this->assertSameQuery('PRAGMA journal_mode = wal', Query::pragma(
            'journal_mode',
            'wal',
        ));

        $this->assertSameQuery(
            'BEGIN IMMEDIATE',
            Query::begin(\Bleksak\SqliteParser\Ast\Enum\BeginMode::Immediate),
        );

        $this->assertSameQuery('EXPLAIN QUERY PLAN SELECT * FROM t', Query::explain(
            'SELECT * FROM t',
            queryPlan: true,
        ));
    }

    public function testStringsAreLiteralsNotFragmentsInOperands(): void
    {
        // 'pending' is data, not SQL: it must render quoted.
        $query = Query::select('*')
            ->from('orders')
            ->where(col('status')->eq('pending'))
            ->toQuery();

        self::assertStringContainsString("'pending'", $query);
    }

    public function testCompoundSelects(): void
    {
        $reference = <<<'SQL'
            SELECT a FROM t1 UNION ALL SELECT a FROM t2 EXCEPT SELECT a FROM t3
            SQL;

        $builder = Query::select('a')
            ->from('t1')
            ->unionAll(Query::select('a')->from('t2'))
            ->except(Query::select('a')->from('t3'));

        $this->assertSameQuery($reference, $builder->build());
    }
}
