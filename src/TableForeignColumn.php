<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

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
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_COMMA) {
            return $this;
        }

        if ($kind === Token::KIND_RIGHT_PAREN) {
            return new TableForeignReferences(
                $this->body,
                $end,
                $this->constraintStart,
                $this->columns,
            );
        }

        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        return new self($this->body, $end, $this->constraintStart, [
            ...$this->columns,
            ExpressionPath::name($kind, $text, $start, $end),
        ]);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
