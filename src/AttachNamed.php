<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Attach;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class AttachNamed extends AbstractStatement
{
    public function __construct(
        public int $start,
        public int $end,
        public AbstractExpr $filename,
        public Name $alias,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Key) {
            return AttachKeyHost::begin(
                $this->start,
                $this->filename,
                $this->alias,
                $token->end,
            );
        }

        if ($token->kind !== TokenKind::Semicolon) {
            throw ParseError::unexpected($token);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Attach(
            filename: $this->filename,
            alias: $this->alias,
            key: null,
            start: $this->start,
            end: $this->end,
        );
    }
}
