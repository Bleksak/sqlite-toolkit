<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class TypeNameSign extends AbstractTypeName
{
    public function __construct(
        TypeNameHostInterface $host,
        TypeNameContext $type,
        public bool $negative,
    ) {
        parent::__construct($host, $type);
    }

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_INTEGER && $kind !== Token::KIND_REAL) {
            throw ParseError::unexpected($text, $start);
        }

        $value = (int) $text;

        return new TypeNameValue(
            $this->host,
            $this->type->withNumber($this->negative ? -$value : $value, $end),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->type->end);
    }
}
