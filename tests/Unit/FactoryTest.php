<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Tests;

use Bleksak\SqliteParser\Ast\BinaryExpr;
use Bleksak\SqliteParser\Ast\CompoundSelect;
use Bleksak\SqliteParser\Ast\CompoundTerm;
use Bleksak\SqliteParser\Ast\Cte;
use Bleksak\SqliteParser\Ast\Enum\SortOrder;
use Bleksak\SqliteParser\Ast\FromSource;
use Bleksak\SqliteParser\Ast\FromTerm;
use Bleksak\SqliteParser\Ast\Limit;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SingleSelect;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Ast\Star;
use Bleksak\SqliteParser\ParseError;
use Bleksak\SqliteParser\Parser;
use PHPUnit\Framework\TestCase;

final class FactoryTest extends TestCase
{
    private Parser $parser;

    #[\Override]
    protected function setUp(): void
    {
        $this->parser = new Parser();
    }

    /**
     * Build a statement with factories, render it, re-parse it, and assert
     * the result equals the AST of parsing the reference SQL directly.
     */
    private function assertSameAst(string $referenceSql, Select $built): void
    {
        $rendered = $built->toQuery();
        $rebuilt = $this->parser->parseStatement($rendered);

        self::assertEquals(
            $this->withoutSpans($this->parser->parseStatement($referenceSql)),
            $this->withoutSpans($rebuilt),
            "factory AST differs from parsed AST\n--- rendered ---\n{$rendered}",
        );
    }

    public function testBuildsSelectsWithScalars(): void
    {
        $this->assertSameAst(
            'SELECT a, b FROM t WHERE a > 1 ORDER BY a DESC LIMIT 5',
            Select::create(body: SingleSelect::create(
                distinct: false,
                items: ['a', 'b'],
                from: ['t'],
                where: 'a > 1',
                orderBy: [SortItem::create('a', SortOrder::Desc)],
                limit: Limit::create(count: 5),
            )),
        );
    }

    public function testBuildsRecursiveCtesWithCompoundSelects(): void
    {
        $this->assertSameAst(
            'WITH RECURSIVE t (n) AS (SELECT 1 UNION ALL SELECT n + 1 FROM t WHERE n < 5) SELECT * FROM t',
            Select::create(
                body: SingleSelect::create(
                    distinct: false,
                    items: [Star::create()],
                    from: ['t'],
                ),
                ctes: [
                    Cte::create(
                        name: 't',
                        materialized: 'any',
                        columns: ['n'],
                        select: Select::create(body: CompoundSelect::create(
                            first: SingleSelect::create(distinct: false, items: [
                                1,
                            ]),
                            terms: [
                                CompoundTerm::create('union all', SingleSelect::create(
                                    distinct: false,
                                    items: ['n + 1'],
                                    from: ['t'],
                                    where: 'n < 5',
                                )),
                            ],
                        )),
                    ),
                ],
                recursive: true,
            ),
        );
    }

    public function testBuildsWindowFunctions(): void
    {
        $ast = Select::create(body: SingleSelect::create(
            distinct: false,
            items: [
                \Bleksak\SqliteParser\Ast\Call::create(
                    name: 'sum',
                    args: ['x'],
                    window: \Bleksak\SqliteParser\Ast\WindowSpec::create(partitionBy: [
                        'a',
                    ], orderBy: [SortItem::create('b')]),
                ),
            ],
            from: ['t'],
        ));

        $rendered = $ast->toQuery();

        self::assertStringContainsString('OVER', $rendered);
        self::assertStringContainsString('PARTITION BY', $rendered);

        // Must re-parse to the same AST.
        self::assertEquals(
            $this->withoutSpans($ast),
            $this->withoutSpans($this->parser->parseStatement($rendered)),
            "window AST differs\n--- rendered ---\n{$rendered}",
        );
    }

    public function testStringFragmentsBecomeNodes(): void
    {
        $ast = Select::create(
            body: SingleSelect::create(
                distinct: false,
                items: ["concat(a, 'x')"],
                from: ['t'],
            ),
        );

        $rendered = $ast->toQuery();

        self::assertStringContainsString('concat', $rendered);
        self::assertStringContainsString("'x'", $rendered);

        // The fragment is a real node: re-parsing the output yields the
        // same AST.
        self::assertEquals(
            $this->withoutSpans($ast),
            $this->withoutSpans($this->parser->parseStatement($rendered)),
            "fragment AST differs\n--- rendered ---\n{$rendered}",
        );
    }

    public function testInvalidStringFragmentsThrow(): void
    {
        $this->expectException(ParseError::class);

        SingleSelect::create(distinct: false, items: ['a >'], from: ['t']);
    }

    public function testEnumsAcceptValuesAndNames(): void
    {
        self::assertSame(SortOrder::Desc, SortItem::create('a', 'desc')->order);
        self::assertSame(SortOrder::Desc, SortItem::create('a', 'DESC')->order);
        self::assertSame(
            SortOrder::Desc,
            SortItem::create('a', SortOrder::Desc)->order,
        );
    }

    public function testUnknownEnumCasesThrow(): void
    {
        $this->expectException(\ValueError::class);

        SortItem::create('a', 'sideways');
    }

    public function testNodeValuesPassThroughUnchanged(): void
    {
        $expr = BinaryExpr::create('>', 'a', 1);
        $term = FromTerm::create(source: FromSource::create(name: 't'));
        $ast = SingleSelect::create(
            distinct: false,
            items: [$expr],
            from: [$term],
        );

        self::assertStringContainsString('a > 1', $ast->toQuery());
    }

    /**
     * Strip the source-span properties (start/end) from an AST tree.
     */
    private function withoutSpans(mixed $value): mixed
    {
        if (\is_object($value)) {
            $out = [];
            foreach (\get_object_vars($value) as $key => $v) {
                if (
                    $key === 'start'
                    || $key === 'end'
                    || $key === 'startOffset'
                    || $key === 'endOffset'
                ) {
                    continue;
                }
                $out[$key] = $this->withoutSpans($v);
            }
            return [$value::class, $out];
        }

        if (\is_array($value)) {
            return \array_map($this->withoutSpans(...), $value);
        }

        return $value;
    }
}
