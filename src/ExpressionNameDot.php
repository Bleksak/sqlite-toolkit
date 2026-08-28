<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A name and the dot after it have been consumed; the next part
 * of the qualified column reference is expected.
 */
final class ExpressionNameDot implements StateInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
        /** The name token before the dot. */
        public Token $first,
        /** Offset just after the dot. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Star) {
            return $this->qualifiedStar($token);
        }

        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new ExpressionNameDotName(
            $this->stack,
            $this->host,
            $this->first,
            $token,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }

    /**
     * "table.*" is a select-list item of its own, so it is only legal
     * where the host allows it and only as the whole item.
     */
    private function qualifiedStar(Token $token): StateInterface
    {
        if (
            !$this->host instanceof StarHostInterface
            || !$this->stack->atStart()
        ) {
            throw StateMachine::unexpected($token);
        }

        return $this->host->qualifiedStar($this->first, $token);
    }
}
