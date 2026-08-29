<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Rollback;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class RollbackTransaction extends AbstractStatement
{
    public function __construct(
        public int $start,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_TO) {
            return new RollbackToKeyword($this->start, $token->end);
        }

        if ($token->kind === Token::KIND_SEMICOLON) {
            return $this->semicolon();
        }

        if (!Token::isName($token->kind)) {
            throw ParseError::unexpected($token);
        }

        return new RollbackNamed(
            $this->start,
            $token->end,
            ExpressionPath::name($token),
        );
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Rollback(name: null, start: $this->start, end: $this->end);
    }
}
