<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api An upsert clause is complete; another one, RETURNING, the
 * trailing semicolon, or the end of input is expected.
 *
 * A further clause may follow only a clause that had an explicit
 * conflict target: a target-less one means "any conflict" and must be
 * the last, exactly where the reference grammar stops recursing.
 */
final class InsertUpsertDone extends AbstractStatement
{
    public function __construct(
        /** The clauses of the INSERT read so far. */
        public InsertContext $context,
        /** Whether the clause just closed had an explicit target. */
        public bool $targeted,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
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
            default => throw StateMachine::unexpected($token),
        };
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return $this->context->toInsert($this->end);
    }
}
