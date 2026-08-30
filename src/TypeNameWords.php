<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Lexer\Token;

final class TypeNameWords extends AbstractTypeName
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_LEFT_PAREN) {
            return new TypeNameParen($this->host, $this->type);
        }

        if (!Token::isName($kind) || ColumnConstraint::startsWithName($kind)) {
            return $this->endOfType($kind, $text, $start, $end);
        }

        return new self(
            $this->host,
            $this->type->withWord($text, $start, $end),
        );
    }
}
