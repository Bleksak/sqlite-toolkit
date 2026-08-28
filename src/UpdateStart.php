<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api UPDATE has been consumed; the OR conflict policy or the target
 * table is expected.
 */
final class UpdateStart implements StateInterface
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
        if ($token->kind === TokenKind::Or) {
            return new UpdateOr($this->context, $token->end);
        }

        return new TargetTableStart(
            new UpdateTargetHost($this->context),
            $this->end,
        )->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
