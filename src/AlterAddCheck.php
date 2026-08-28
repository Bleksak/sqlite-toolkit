<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The CHECK of an added constraint has been consumed; the
 * opening parenthesis of its expression is expected.
 */
final class AlterAddCheck implements StateInterface
{
    public function __construct(
        /** The ALTER TABLE read so far. */
        public AlterContext $context,
        /** Offset just after CHECK. */
        public int $end,
        /** Offset where the action starts. */
        public int $actionStart,
        /** The constraint name, if CONSTRAINT gave one. */
        public ?Name $name,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::LeftParen) {
            throw StateMachine::unexpected($token);
        }

        return new ExpressionOperand(
            new ExpressionStack($this->context->numbering),
            new AlterCheckHost($this->context, $this->actionStart, $this->name),
            $token->end,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
