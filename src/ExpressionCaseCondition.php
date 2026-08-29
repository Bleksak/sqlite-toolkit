<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionCaseCondition extends AbstractExpressionCase
{
    public function __construct(
        ExpressionStack $stack,
        CaseContext $case,
        public AbstractExpr $condition,
    ) {
        parent::__construct($stack, $case);
    }

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== Token::KIND_THEN) {
            throw ParseError::unexpected($token);
        }

        return $this->branch(
            new ExpressionCaseThenHost(
                $this->stack,
                $this->case,
                $this->condition,
            ),
            $token->end,
        );
    }
}
