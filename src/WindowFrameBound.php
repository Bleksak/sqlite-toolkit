<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A frame bound is expected: UNBOUNDED PRECEDING or FOLLOWING,
 * CURRENT ROW, or an expression followed by PRECEDING or FOLLOWING.
 */
final class WindowFrameBound implements StateInterface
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
        if ($token->kind === TokenKind::Unbounded) {
            return new WindowFrameUnbounded(
                $this->host,
                $this->spec,
                $this->between,
                $this->second,
            );
        }

        if ($token->kind === TokenKind::Current) {
            return new WindowFrameCurrent(
                $this->host,
                $this->spec,
                $this->between,
                $this->second,
                $token->start,
            );
        }

        return new ExpressionOperand(
            new ExpressionStack($this->spec->numbering),
            new WindowFrameExpressionHost(
                $this->host,
                $this->spec,
                $this->between,
                $this->second,
            ),
            $this->spec->start,
        )->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->spec->start);
    }
}
