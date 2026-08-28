<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A set item is complete; the comma before the next one, FROM,
 * WHERE, RETURNING, the trailing semicolon, or the end of input is
 * expected.
 */
final class UpdateSetItem extends AbstractStatement
{
    public function __construct(
        /** The clauses of the UPDATE read so far. */
        public UpdateContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::Comma => new UpdateSet($this->context, $token->end),
            TokenKind::From => new FromStart(
                new UpdateFromHost($this->context),
                [],
                $this->context->numbering,
                null,
                $token->end,
            ),
            TokenKind::Where => UpdateWhereHost::begin(
                $this->context,
                $token->end,
            ),
            TokenKind::Returning => ReturningItemHost::begin(
                new UpdateReturningHost($this->context),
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
        return $this->context->toUpdate($this->end);
    }
}
