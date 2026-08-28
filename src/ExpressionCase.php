<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api CASE has been consumed. WHEN starts the first branch straight
 * away; anything else is the operand of the "CASE operand WHEN …"
 * form.
 */
final class ExpressionCase extends AbstractExpressionCase
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::When) {
            return $this->branch(
                new ExpressionCaseWhenHost(
                    $this->stack,
                    $this->host,
                    $this->case,
                ),
                $token->end,
            );
        }

        return $this->branch(
            new ExpressionCaseOperandHost(
                $this->stack,
                $this->host,
                $this->case,
            ),
            $this->case->start,
        )->next($token, $temporaryAst);
    }
}
