<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ValuesRowClose implements StateInterface
{
    /** @param list<list<AbstractExpr>> $rows */
    public function __construct(
        public ValuesRowsHostInterface $host,
        public ParameterNumbering $numbering,
        public int $start,
        public array $rows,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::RightParen) {
            throw ParseError::unexpected($token);
        }

        return new ValuesRowsDone(
            $this->host,
            $this->numbering,
            $this->start,
            $token->end,
            $this->rows,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->start);
    }
}
