<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Lexer\Token;

final class TypeNameStart extends AbstractTypeName
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if (!Token::isName($kind) || ColumnConstraint::startsWithName($kind)) {
            return $this->endOfType($kind, $text, $start, $end);
        }

        return new TypeNameWords(
            $this->host,
            $this->type->withWord($text, $start, $end),
        );
    }
}
