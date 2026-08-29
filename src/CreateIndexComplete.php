<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\CreateIndex;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class CreateIndexComplete extends AbstractStatement
{
    public function __construct(
        public CreateContext $context,
        public int $end,
        public Name $table,
        /** @var list<SortItem> The indexed columns. */
        public array $columns,
        public ?AbstractExpr $where = null,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_WHERE && $this->where === null) {
            return new ExpressionOperand(
                new ExpressionStack(
                    new CreateIndexWhereHost(
                        $this->context,
                        $this->table,
                        $this->columns,
                    ),
                    $this->context->numbering,
                ),
                $token->end,
            );
        }

        if ($token->kind !== Token::KIND_SEMICOLON) {
            throw ParseError::unexpected($token);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new CreateIndex(
            db: $this->context->db,
            name: $this->context->name,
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
