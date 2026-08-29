<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionCaseElseResult extends AbstractExpressionCase
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::End) {
            throw ParseError::unexpected($token);
        }

        return $this->end($token);
    }
}
