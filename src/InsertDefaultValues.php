<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api INSERT … DEFAULT VALUES has been consumed. That source takes no
 * upsert, so only RETURNING, the trailing semicolon, or the end of
 * input is expected.
 */
final class InsertDefaultValues extends AbstractStatement
{
    public function __construct(
        /** The clauses of the INSERT read so far. */
        public InsertContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::Returning => ReturningItemHost::begin(
                new InsertReturningHost($this->context),
                [],
                $this->context->numbering,
                $token->end,
            ),
            TokenKind::Semicolon => $this->semicolon(),
            default => throw StateMachine::unexpected($token),
        };
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return $this->context->toInsert($this->end);
    }
}
