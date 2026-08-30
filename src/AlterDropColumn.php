<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\DropColumnAction;
use Bleksak\SqliteToolkit\Lexer\Token;

final class AlterDropColumn implements StateInterface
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
        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        return new AlterComplete(
            $this->context,
            $end,
            new DropColumnAction(
                column: ExpressionPath::name($kind, $text, $start, $end),
                start: $this->end,
                end: $end,
            ),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
