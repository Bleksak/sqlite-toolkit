<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TableForeignColumn implements StateInterface
{
    public function __construct(
        public CreateTableContext $body,
        public int $end,
        public int $constraintStart,
        /** @var list<Name> The constrained columns so far. */
        public array $columns,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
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
            throw ParseError::unexpected($token);
        }

        return new self($this->body, $token->end, $this->constraintStart, [
            ...$this->columns,
            ExpressionPath::name($token),
        ]);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
