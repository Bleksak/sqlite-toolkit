<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionCase extends AbstractExpressionCase
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_WHEN) {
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
        )->next($token);
    }
}
