<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Lexer\Token;

final class UpdateReturningComplete extends AbstractStatement
{
    public function __construct(
        public UpdateContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return match ($kind) {
            Token::KIND_SEMICOLON => $this->semicolon(),
            default => throw ParseError::unexpected($text, $start),
        };
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return $this->context->toUpdate($this->end);
    }
}
