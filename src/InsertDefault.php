<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\DefaultValues;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The DEFAULT of an INSERT … DEFAULT VALUES has been consumed;
 * VALUES is expected.
 */
final class InsertDefault implements StateInterface
{
    public function __construct(
        /** The clauses of the INSERT read so far. */
        public InsertContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::Values) {
            throw StateMachine::unexpected($token);
        }

        $this->context->source = new DefaultValues(
            start: $this->end,
            end: $token->end,
        );

        return new InsertDefaultValues($this->context, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
