<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\FrameBoundKind;
use Bleksak\SqliteParser\Ast\FrameBound;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The CURRENT of a CURRENT ROW frame bound has been consumed; ROW
 * is expected.
 */
final class WindowFrameCurrent implements StateInterface
{
    public function __construct(
        /** Where the finished spec goes. */
        public WindowSpecHostInterface $host,
        /** The spec read so far. */
        public WindowSpecContext $spec,
        /** Whether the frame is a BETWEEN of two bounds. */
        public bool $between,
        /** Whether this is the second bound of a BETWEEN. */
        public bool $second,
        /** Offset of the CURRENT keyword. */
        public int $boundStart,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::Row) {
            throw StateMachine::unexpected($token);
        }

        return WindowSpecPart::bound(
            $this->host,
            $this->spec,
            new FrameBound(
                kind: FrameBoundKind::CurrentRow,
                expr: null,
                start: $this->boundStart,
                end: $token->end,
            ),
            $this->between,
            $this->second,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->spec->start);
    }
}
