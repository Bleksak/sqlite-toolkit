<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\Star;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final readonly class SelectItemHost implements StarHostInterface
{
    public function __construct(
        public SelectContext $context,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        $this->context->items[] = SelectItemComplete::item($expr);

        return new SelectItemComplete($this->context, $expr);
    }

    #[\Override]
    public function star(Token $star): StateInterface
    {
        $this->context->items[] = new SelectItem(
            expr: new Star(start: $star->start, end: $star->end),
            starTable: null,
            alias: null,
            start: $star->start,
            end: $star->end,
        );

        return new SelectItemDone($this->context, $star->end);
    }

    #[\Override]
    public function qualifiedStar(Token $table, Token $star): StateInterface
    {
        $this->context->items[] = new SelectItem(
            expr: null,
            starTable: ExpressionPath::name($table),
            alias: null,
            start: $table->start,
            end: $star->end,
        );

        return new SelectItemDone($this->context, $star->end);
    }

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
