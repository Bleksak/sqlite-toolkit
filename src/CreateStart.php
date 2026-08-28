<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api CREATE has been consumed; a TEMP, UNIQUE or VIRTUAL modifier or
 * the kind of object is expected.
 */
final class CreateStart implements StateInterface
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
        if ($token->kind === TokenKind::Temp) {
            $this->context->temp = true;

            return new CreateTemp($this->context, $token->end);
        }

        if ($token->kind === TokenKind::Unique) {
            $this->context->unique = true;

            return new CreateUnique($this->context, $token->end);
        }

        if ($token->kind === TokenKind::Virtual) {
            return new CreateVirtual($this->context, $token->end);
        }

        return CreateObject::of($this->context, $token);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
