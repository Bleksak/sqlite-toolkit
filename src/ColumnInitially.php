<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The INITIALLY of a deferrability clause has been consumed;
 * DEFERRED or IMMEDIATE is expected.
 */
final class ColumnInitially implements StateInterface
{
    public function __construct(
        /** Where the finished column goes. */
        public ColumnDefHostInterface $host,
        /** The column being read. */
        public ColumnDefContext $column,
        /** Offset just after the last consumed token. */
        public int $end,
        /** Whether the key is deferrable. */
        public bool $deferrable,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (
            $token->kind !== TokenKind::Deferred
            && $token->kind !== TokenKind::Immediate
        ) {
            throw StateMachine::unexpected($token);
        }

        $this->column->defer(
            $this->deferrable,
            $token->kind === TokenKind::Deferred,
            $token->end,
        );

        return new ColumnConstraints($this->host, $this->column, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
