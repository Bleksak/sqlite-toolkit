<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\Star;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * Receives one item of a RETURNING list. The items are result
 * columns, star forms included, so they are read exactly like a
 * select list's.
 *
 * @internal
 */
final readonly class ReturningItemHost implements StarHostInterface
{
    /** @param list<SelectItem> $items */
    public function __construct(
        /** Where the finished list goes. */
        public ReturningHostInterface $host,
        /** The items completed so far. */
        public array $items,
        /** Numbers the bound parameters of the statement. */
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

    /**
     * Begins the next item of the list.
     *
     * @param list<SelectItem> $items
     */
    public static function begin(
        ReturningHostInterface $host,
        array $items,
        ParameterNumbering $numbering,
        int $end,
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack($numbering),
            new self($host, $items, $numbering),
            $end,
        );
    }
}
