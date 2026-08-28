<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The opening parenthesis of a window specification has been
 * consumed; a base window name, PARTITION, ORDER, a frame, or the
 * closing parenthesis is expected.
 */
final class WindowSpecStart implements StateInterface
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
        if (
            $this->spec->base === null
            && $this->spec->partitionBy === []
            && $this->spec->orderBy === []
            && $token->kind->isName()
            && !WindowSpecPart::starts($token)
        ) {
            $this->spec->base = ExpressionPath::name($token);

            return new self($this->host, $this->spec);
        }

        return (
            WindowSpecPart::next(
                $this->host,
                $this->spec,
                $token,
            ) ?? throw StateMachine::unexpected($token)
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->spec->start);
    }
}
