<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The first bound of a BETWEEN frame has been consumed; AND is
 * expected.
 */
final class WindowFrameAnd implements StateInterface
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
        if ($token->kind !== TokenKind::And) {
            throw StateMachine::unexpected($token);
        }

        return new WindowFrameBound($this->host, $this->spec, true, true);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->spec->start);
    }
}
