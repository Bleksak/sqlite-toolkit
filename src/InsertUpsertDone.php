<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Lexer\Token;

final class InsertUpsertDone extends AbstractStatement
{
    public function __construct(
        public InsertContext $context,
        public bool $targeted,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_ON && $this->targeted) {
            return new InsertOn($this->context, $start, $end);
        }

        return match ($kind) {
            Token::KIND_RETURNING => ReturningItemHost::begin(
                new InsertReturningHost($this->context),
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
        return $this->context->toInsert($this->end);
    }
}
