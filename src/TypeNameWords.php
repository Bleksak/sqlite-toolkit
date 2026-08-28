<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api At least one word of a declared type has been consumed;
 * further words, the opening parenthesis of a precision, or the end
 * of the type is expected.
 */
final class TypeNameWords extends AbstractTypeName
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::LeftParen) {
            return new TypeNameParen($this->host, $this->type);
        }

        if (
            !$token->kind->isName()
            || ColumnConstraint::startsWithName($token->kind)
        ) {
            return $this->endOfType($token, $temporaryAst);
        }

        return new self($this->host, $this->type->withWord($token));
    }
}
