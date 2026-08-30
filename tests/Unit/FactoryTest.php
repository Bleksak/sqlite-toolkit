<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Tests;

use Bleksak\SqliteToolkit\Ast\BinaryExpr;
use Bleksak\SqliteToolkit\Ast\CompoundSelect;
use Bleksak\SqliteToolkit\Ast\CompoundTerm;
use Bleksak\SqliteToolkit\Ast\Cte;
use Bleksak\SqliteToolkit\Ast\Enum\BinaryOperator;
use Bleksak\SqliteToolkit\Ast\Enum\CompoundOp;
use Bleksak\SqliteToolkit\Ast\Enum\CteMaterialized;
use Bleksak\SqliteToolkit\Ast\Enum\SortOrder;
use Bleksak\SqliteToolkit\Ast\FromSource;
use Bleksak\SqliteToolkit\Ast\FromTerm;
use Bleksak\SqliteToolkit\Ast\Limit;
use Bleksak\SqliteToolkit\Ast\Select;
use Bleksak\SqliteToolkit\Ast\SingleSelect;
use Bleksak\SqliteToolkit\Ast\SortItem;
use Bleksak\SqliteToolkit\Ast\Star;
use Bleksak\SqliteToolkit\ParseError;
use Bleksak\SqliteToolkit\Parser;
use PHPUnit\Framework\TestCase;

final class FactoryTest extends TestCase
{
    private Parser $parser;

    #[\Override]
    protected function setUp(): void
    {
        $this->parser = new Parser();
    }

    private function assertSameAst(string $referenceSql, Select $built): void
    {
        $rendered = $built->toQuery();
        $rebuilt = $this->parser->parse($rendered)[0];

        self::assertEquals(
            $this->withoutSpans($this->parser->parse($referenceSql)[0]),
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
                        materialized: CteMaterialized::Any,
                        columns: ['n'],
                        select: Select::create(body: CompoundSelect::create(
                            first: SingleSelect::create(distinct: false, items: [
                                1,
                            ]),
                            terms: [
                                CompoundTerm::create(CompoundOp::UnionAll, SingleSelect::create(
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
                \Bleksak\SqliteToolkit\Ast\Call::create(
                    name: 'sum',
                    args: ['x'],
                    window: \Bleksak\SqliteToolkit\Ast\WindowSpec::create(partitionBy: [
                        'a',
                    ], orderBy: [SortItem::create('b')]),
                ),
            ],
            from: ['t'],
        ));

        $rendered = $ast->toQuery();

        self::assertStringContainsString('OVER', $rendered);
        self::assertStringContainsString('PARTITION BY', $rendered);

        self::assertEquals(
            $this->withoutSpans($ast),
            $this->withoutSpans($this->parser->parse($rendered)[0]),
            "window AST differs\n--- rendered ---\n{$rendered}",
        );
    }

    public function testStringFragmentsBecomeNodes(): void
    {
        $ast = Select::create(body: SingleSelect::create(
            distinct: false,
            items: ["concat(a, 'x')"],
            from: ['t'],
        ));

        $rendered = $ast->toQuery();

        self::assertStringContainsString('concat', $rendered);
        self::assertStringContainsString("'x'", $rendered);

        self::assertEquals(
            $this->withoutSpans($ast),
            $this->withoutSpans($this->parser->parse($rendered)[0]),
            "fragment AST differs\n--- rendered ---\n{$rendered}",
        );
    }

    public function testInvalidStringFragmentsThrow(): void
    {
        $this->expectException(ParseError::class);

        SingleSelect::create(distinct: false, items: ['a >'], from: ['t']);
    }

    public function testEnumsAcceptVariants(): void
    {
        self::assertSame(
            SortOrder::Desc,
            SortItem::create('a', SortOrder::Desc)->order,
        );
    }

    public function testNodeValuesPassThroughUnchanged(): void
    {
        $expr = BinaryExpr::create(BinaryOperator::Greater, 'a', 1);
        $term = FromTerm::create(source: FromSource::create(name: 't'));
        $ast = SingleSelect::create(
            distinct: false,
            items: [$expr],
            from: [$term],
        );

        self::assertStringContainsString('a > 1', $ast->toQuery());
    }

    private function withoutSpans(mixed $value): mixed
    {
        if (\is_object($value)) {
            $vars = \get_object_vars($value);
            unset(
                $vars['start'],
                $vars['end'],
                $vars['startOffset'],
                $vars['endOffset'],
            );

            return [$value::class, \array_map($this->withoutSpans(...), $vars)];
        }

        if (\is_array($value)) {
            return \array_map($this->withoutSpans(...), $value);
        }

        return $value;
    }
}
