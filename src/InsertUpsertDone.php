<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class InsertUpsertDone extends AbstractStatement
{
    public function __construct(
        public InsertContext $context,
        public bool $targeted,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::On && $this->targeted) {
            return new InsertOn($this->context, $token->start, $token->end);
        }

        return match ($token->kind) {
            TokenKind::Returning => ReturningItemHost::begin(
                new InsertReturningHost($this->context),
                [],
                $this->context->numbering,
                $token->end,
            ),
            TokenKind::Semicolon => $this->semicolon(),
            default => throw ParseError::unexpected($token),
        };
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return $this->context->toInsert($this->end);
    }
}
