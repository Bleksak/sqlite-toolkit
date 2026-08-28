<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The UNIQUE of a CREATE has been consumed; INDEX is expected.
 */
final class CreateUnique implements StateInterface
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
        if ($token->kind !== TokenKind::Index) {
            throw StateMachine::unexpected($token);
        }

        $this->context->kind = CreateKind::Index;

        return new CreateNameStart($this->context, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
