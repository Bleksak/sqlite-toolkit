<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\SelectItem;
use Bleksak\SqliteToolkit\Lexer\Token;

final class SelectItemComplete extends AbstractCompleteSelect
{
    public function __construct(
        SelectContext $context,
        public AbstractExpr $expr,
    ) {
        parent::__construct($context, $expr->end);
    }

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_AS) {
            return new SelectItemAs($this->context, $end);
        }

        if (Token::isName($kind)) {
            $this->context->aliasLastItem(ExpressionPath::name(
                $kind,
                $text,
                $start,
                $end,
            ));

            return new SelectItemDone($this->context, $end);
        }

        return new SelectItemDone($this->context, $this->end)->next(
            $kind,
            $text,
            $start,
            $end,
        );
    }

    public static function item(AbstractExpr $expr): SelectItem
    {
        return new SelectItem(
            expr: $expr,
            starTable: null,
            alias: null,
            start: $expr->start,
            end: $expr->end,
        );
    }
}
