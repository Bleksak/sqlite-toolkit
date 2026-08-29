<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

final class FromUsingOpen extends AbstractFromTerm
{
    /**
     * @param list<FromTermContext> $terms
     * @param list<Name> $columns
     */
    public function __construct(
        FromListHostInterface $host,
        array $terms,
        FromTermContext $pending,
        public JoinContext $join,
        ParameterNumbering $numbering,
        public array $columns,
    ) {
        parent::__construct($host, $terms, $pending, $numbering);
    }

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        return new FromUsingName(
            $this->host,
            $this->terms,
            $this->pending,
            $this->join,
            $this->numbering,
            [
                ...$this->columns,
                ExpressionPath::name($kind, $text, $start, $end),
            ],
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->pending->end);
    }
}
