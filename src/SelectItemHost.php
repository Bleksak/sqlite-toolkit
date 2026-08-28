<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\Star;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * Receives one select-list item. An expression item may still take an
 * alias, so it waits; the star forms take none and are done as soon
 * as they are read.
 *
 * @internal
 */
final readonly class SelectItemHost implements StarHostInterface
{
    public function __construct(
        /** The clauses of the select read so far. */
        public SelectContext $context,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new SelectItemComplete(
            $this->context->withItem(SelectItemComplete::item($expr)),
            $expr,
        );
    }

    #[\Override]
    public function star(Token $star): StateInterface
    {
        return new SelectItemDone(
            $this->context->withItem(new SelectItem(
                expr: new Star(start: $star->start, end: $star->end),
                starTable: null,
                alias: null,
                start: $star->start,
                end: $star->end,
            )),
            $star->end,
        );
    }

    #[\Override]
    public function qualifiedStar(Token $table, Token $star): StateInterface
    {
        return new SelectItemDone(
            $this->context->withItem(new SelectItem(
                expr: null,
                starTable: ExpressionPath::name($table),
                alias: null,
                start: $table->start,
                end: $star->end,
            )),
            $star->end,
        );
    }

    /** Begins the next select-list item. */
    public static function begin(
        SelectContext $context,
        int $end,
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack($context->numbering),
            new self($context),
            $end,
        );
    }
}
