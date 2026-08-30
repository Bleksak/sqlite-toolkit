<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Lexer\Token;

final class FromUsingName extends AbstractFromTerm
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
        if ($kind === Token::KIND_COMMA) {
            return new FromUsingOpen(
                $this->host,
                $this->terms,
                $this->pending,
                $this->join,
                $this->numbering,
                $this->columns,
            );
        }

        if ($kind !== Token::KIND_RIGHT_PAREN) {
            throw ParseError::unexpected($text, $start);
        }

        return new FromJoined(
            $this->host,
            $this->terms,
            $this->pending->withJoin(
                $this->join->withUsing($this->columns),
                $end,
            ),
            $this->numbering,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->pending->end);
    }
}
