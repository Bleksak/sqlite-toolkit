<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionCaseCondition extends AbstractExpressionCase
{
    public function __construct(
        ExpressionStack $stack,
        ExpressionHostInterface $host,
        CaseContext $case,
        public AbstractExpr $condition,
    ) {
        parent::__construct($stack, $host, $case);
    }

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::Then) {
            throw ParseError::unexpected($token);
        }

        return $this->branch(
            new ExpressionCaseThenHost(
                $this->stack,
                $this->host,
                $this->case,
                $this->condition,
            ),
            $token->end,
        );
    }
}
