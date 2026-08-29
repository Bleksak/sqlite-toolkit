<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionIn implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public int $end,
        public AbstractExpr $left,
        public bool $not,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::LeftParen) {
            return new ExpressionInParen(
                $this->stack,
                $this->host,
                $this->stack->openInListFrame(
                    $token->start,
                    $this->left,
                    $this->not,
                ),
                $token->end,
            );
        }

        if (!$token->kind->isName()) {
            throw ParseError::unexpected($token);
        }

        return new ExpressionInTable(
            $this->stack,
            $this->host,
            $this->left,
            $this->not,
            $token,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
