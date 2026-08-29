<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class SelectItemComplete extends AbstractCompleteSelect
{
    public function __construct(
        SelectContext $context,
        public AbstractExpr $expr,
    ) {
        parent::__construct($context, $expr->end);
    }

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::As) {
            return new SelectItemAs($this->context, $token->end);
        }

        if ($token->kind->isName()) {
            $this->context->aliasLastItem(ExpressionPath::name($token));

            return new SelectItemDone($this->context, $token->end);
        }

        return new SelectItemDone($this->context, $this->end)->next($token);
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
