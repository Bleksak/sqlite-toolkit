<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The name of a CREATE has been consumed. A dot makes it the
 * database and the next name the object; anything else starts the
 * body, which differs per kind.
 */
final class CreateNamed implements StateInterface
{
    public function __construct(
        /** The head of the CREATE read so far. */
        public CreateContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The name read so far. */
        public Name $name,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Dot && $this->context->db === null) {
            $this->context->db = $this->name;

            return new CreateNameDot($this->context, $token->end);
        }

        $this->context->name = $this->name;

        return CreateBody::of($this->context, $token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
