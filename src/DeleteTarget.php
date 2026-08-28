<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The table of a DELETE has been consumed; WHERE, RETURNING, the
 * trailing semicolon, or the end of input is expected.
 */
final class DeleteTarget extends AbstractStatement
{
    public function __construct(
        /** The clauses of the DELETE read so far. */
        public DeleteContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::Where => DeleteWhereHost::begin(
                $this->context,
                $token->end,
            ),
            TokenKind::Returning => ReturningItemHost::begin(
                new DeleteReturningHost($this->context),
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
        return $this->context->toDelete($this->end);
    }
}
