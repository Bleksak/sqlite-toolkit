<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The table a trigger watches has been consumed; a database
 * qualification, FOR EACH ROW, WHEN or BEGIN is expected.
 */
final class TriggerTable implements StateInterface
{
    public function __construct(
        /** The trigger read so far. */
        public TriggerContext $trigger,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (
            $token->kind === TokenKind::Dot
            && $this->trigger->onTableDb === null
        ) {
            $this->trigger->onTableDb = $this->trigger->onTable;
            $this->trigger->onTable = null;

            return new TriggerTableDot($this->trigger, $token->end);
        }

        return TriggerTail::next($this->trigger, $token);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
