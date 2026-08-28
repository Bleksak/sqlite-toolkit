<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A statement of a trigger body is being read. Every token goes
 * to the statement's own machine; the semicolon that terminates it
 * closes it and returns to the body.
 */
final class TriggerStatement implements StateInterface
{
    public function __construct(
        /** The trigger read so far. */
        public TriggerContext $trigger,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The state of the statement being read. */
        public StateInterface $inner,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        $inner = $this->inner->next($token, $temporaryAst);

        if ($token->kind !== TokenKind::Semicolon) {
            return new self($this->trigger, $token->end, $inner);
        }

        $statement = $inner->build($temporaryAst);

        if (!$statement instanceof StatementInterface) {
            throw new \LogicException(
                'unreachable: a trigger body statement is not a statement',
            );
        }

        $this->trigger->body[] = $statement;

        return new TriggerBody($this->trigger, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
