<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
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
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Dot && $this->context->db === null) {
            $this->context->db = $this->context->name;
            $this->context->name = null;

            return new CreateNameDot($this->context, $token->end);
        }

        return CreateBody::of($this->context, $token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
