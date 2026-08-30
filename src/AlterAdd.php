<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class AlterAdd implements StateInterface
{
    public function __construct(
        public AlterContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_CONSTRAINT) {
            return new AlterAddConstraint($this->context, $end);
        }

        if ($kind === Token::KIND_CHECK) {
            return new AlterAddCheck($this->context, $end, $start, null);
        }

        if ($kind === Token::KIND_COLUMN) {
            return new AlterAddColumn($this->context, $end);
        }

        return new AlterAddColumn($this->context, $this->end)->next(
            $kind,
            $text,
            $start,
            $end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
