<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The RANGE, ROWS or GROUPS of a frame has been consumed; its
 * bound, or BETWEEN and two bounds, is expected.
 */
final class WindowFrameStart implements StateInterface
{
    public function __construct(
        /** Where the finished spec goes. */
        public WindowSpecHostInterface $host,
        /** The spec read so far. */
        public WindowSpecContext $spec,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Between) {
            return new WindowFrameBound($this->host, $this->spec, true, false);
        }

        return new WindowFrameBound(
            $this->host,
            $this->spec,
            false,
            false,
        )->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->spec->start);
    }
}
