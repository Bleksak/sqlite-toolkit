<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The target table of an INSERT has been consumed; the column
 * list or the source is expected.
 */
final class InsertTarget implements StateInterface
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
        if ($token->kind === TokenKind::LeftParen) {
            return new InsertColumns($this->context, $token->end);
        }

        return match ($token->kind) {
            TokenKind::Values => new ValuesStart(
                new InsertValuesHost($this->context),
                $this->context->numbering,
                $token->start,
                $token->end,
            ),
            TokenKind::Select => NestedSelect::begin(
                new InsertSelectHost($this->context),
                $this->context->numbering,
            )->next($token, $temporaryAst),
            TokenKind::Default => $this->context->inTrigger
                ? throw StateMachine::unexpected($token)
                : new InsertDefault($this->context, $token->start),
            default => throw StateMachine::unexpected($token),
        };
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
