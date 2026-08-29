<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class StatementSemicolon implements StatementEndInterface
{
    public function __construct(
        public AbstractAstNode&StatementInterface $statement,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        throw ParseError::unexpected($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->statement;
    }
}
