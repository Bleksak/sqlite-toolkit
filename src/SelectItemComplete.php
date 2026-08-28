<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A select-list item's expression is complete. An alias may
 * still follow, with or without AS; anything else settles the item
 * as it stands.
 */
final class SelectItemComplete extends AbstractCompleteSelect
{
    public function __construct(
        /** The clauses of the select, with this item already added. */
        SelectContext $context,
        /** The item's expression. */
        public AbstractExpr $expr,
    ) {
        parent::__construct($context, $expr->end);
    }

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::As) {
            return new SelectItemAs($this->context, $token->end);
        }

        if ($token->kind->isName()) {
            return new SelectItemDone(
                $this->context->withAliasedLastItem(ExpressionPath::name(
                    $token,
                )),
                $token->end,
            );
        }

        return new SelectItemDone($this->context, $this->end)->next(
            $token,
            $temporaryAst,
        );
    }

    /** The unaliased SelectItem an expression builds. */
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
