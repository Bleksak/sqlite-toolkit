<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\Star;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final readonly class ReturningItemHost implements StarHostInterface
{
    /** @param list<SelectItem> $items */
    public function __construct(
        public ReturningHostInterface $host,
        public array $items,
        public ParameterNumbering $numbering,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new ReturningItemComplete(
            $this->host,
            $this->items,
            $this->numbering,
            new SelectItem(
                expr: $expr,
                starTable: null,
                alias: null,
                start: $expr->start,
                end: $expr->end,
            ),
        );
    }

    #[\Override]
    public function star(Token $star): StateInterface
    {
        return new ReturningItemDone(
            $this->host,
            $this->items,
            $this->numbering,
            new SelectItem(
                expr: new Star(start: $star->start, end: $star->end),
                starTable: null,
                alias: null,
                start: $star->start,
                end: $star->end,
            ),
        );
    }

    #[\Override]
    public function qualifiedStar(Token $table, Token $star): StateInterface
    {
        return new ReturningItemDone(
            $this->host,
            $this->items,
            $this->numbering,
            new SelectItem(
                expr: null,
                starTable: ExpressionPath::name($table),
                alias: null,
                start: $table->start,
                end: $star->end,
            ),
        );
    }

    /** @param list<SelectItem> $items */
    public static function begin(
        ReturningHostInterface $host,
        array $items,
        ParameterNumbering $numbering,
        int $end,
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack(
                new self($host, $items, $numbering),
                $numbering,
            ),
            $end,
        );
    }
}
