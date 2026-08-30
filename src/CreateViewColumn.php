<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Lexer\Token;

final class CreateViewColumn implements StateInterface
{
    public function __construct(
        public CreateContext $context,
        public int $end,
        /** @var list<Name> The view column names. */
        public array $columns,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_COMMA) {
            return new CreateViewColumns($this->context, $end, $this->columns);
        }

        if ($kind !== Token::KIND_RIGHT_PAREN) {
            throw ParseError::unexpected($text, $start);
        }

        return new CreateViewStart($this->context, $end, $this->columns);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
