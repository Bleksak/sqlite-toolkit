<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Lexer\Token;

final class UpdateSetComplete extends AbstractStatement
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
            Token::KIND_FROM => new FromStart(
                new UpdateFromHost($this->context),
                [],
                $this->context->numbering,
                null,
                $end,
            ),
            Token::KIND_WHERE => UpdateWhereHost::begin($this->context, $end),
            Token::KIND_RETURNING => ReturningItemHost::begin(
                new UpdateReturningHost($this->context),
                [],
                $this->context->numbering,
                $end,
            ),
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
