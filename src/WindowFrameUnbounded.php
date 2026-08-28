<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\FrameBoundKind;
use Bleksak\SqliteParser\Ast\FrameBound;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The UNBOUNDED of a frame bound has been consumed; PRECEDING or
 * FOLLOWING is expected.
 */
final class WindowFrameUnbounded implements StateInterface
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
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        $kind = match ($token->kind) {
            TokenKind::Preceding => FrameBoundKind::UnboundedPreceding,
            TokenKind::Following => FrameBoundKind::UnboundedFollowing,
            default => throw StateMachine::unexpected($token),
        };

        return WindowSpecPart::bound(
            $this->host,
            $this->spec,
            new FrameBound(
                kind: $kind,
                expr: null,
                start: $token->start,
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
