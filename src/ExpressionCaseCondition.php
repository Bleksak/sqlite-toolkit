<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A WHEN condition has been consumed; THEN is expected.
 */
final class ExpressionCaseCondition extends AbstractExpressionCase
{
    public function __construct(
        ExpressionStack $stack,
        ExpressionHostInterface $host,
        CaseContext $case,
        /** The condition of the branch being read. */
        public AbstractExpr $condition,
    ) {
        parent::__construct($stack, $host, $case);
    }

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::Then) {
            throw StateMachine::unexpected($token);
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
