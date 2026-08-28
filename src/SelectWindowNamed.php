<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A window definition name has been consumed; AS is expected.
 */
final class SelectWindowNamed implements StateInterface
{
    public function __construct(
        /** The clauses of the select read so far. */
        public SelectContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The window name. */
        public Name $name,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::As) {
            throw StateMachine::unexpected($token);
        }

        return new SelectWindowAs($this->context, $token->end, $this->name);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
