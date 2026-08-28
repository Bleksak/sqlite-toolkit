<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A FOREIGN KEY column list is open; the next column name, or the
 * closing parenthesis, is expected. The names are bare "nm" items —
 * COLLATE and ASC/DESC are rejected here.
 */
final class TableForeignColumn implements StateInterface
{
    public function __construct(
        /** The body of the CREATE TABLE read so far. */
        public CreateTableContext $body,
        /** Offset just after the last consumed token. */
        public int $end,
        /** Offset where this constraint starts. */
        public int $constraintStart,
        /** @var list<Name> The constrained columns so far. */
        public array $columns,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Comma) {
            return $this;
        }

        if ($token->kind === TokenKind::RightParen) {
            return new TableForeignReferences(
                $this->body,
                $token->end,
                $this->constraintStart,
                $this->columns,
            );
        }

        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new self($this->body, $token->end, $this->constraintStart, [
            ...$this->columns,
            ExpressionPath::name($token),
        ]);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
