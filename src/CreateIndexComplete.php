<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\CreateIndex;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A CREATE INDEX is complete; its partial-index WHERE, the
 * trailing semicolon, or the end of input is expected.
 */
final class CreateIndexComplete extends AbstractStatement
{
    public function __construct(
        /** The head of the CREATE read so far. */
        public CreateContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The table being indexed. */
        public Name $table,
        /** @var list<SortItem> The indexed columns. */
        public array $columns,
        /** The partial-index condition. */
        public ?AbstractExpr $where = null,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Where && $this->where === null) {
            return new ExpressionOperand(
                new ExpressionStack($this->context->numbering),
                new CreateIndexWhereHost(
                    $this->context,
                    $this->table,
                    $this->columns,
                ),
                $token->end,
            );
        }

        if ($token->kind !== TokenKind::Semicolon) {
            throw StateMachine::unexpected($token);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new CreateIndex(
            db: $this->context->db,
            name: $this->context->name(),
            unique: $this->context->unique,
            ifNotExists: $this->context->ifNotExists,
            table: $this->table,
            columns: $this->columns,
            where: $this->where,
            start: $this->context->start,
            end: $this->end,
        );
    }
}
