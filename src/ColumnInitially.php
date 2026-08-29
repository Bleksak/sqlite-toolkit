<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ColumnInitially implements StateInterface
{
    public function __construct(
        public ColumnDefHostInterface $host,
        public ColumnDefContext $column,
        public int $end,
        public bool $deferrable,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (
            $token->kind !== TokenKind::Deferred
            && $token->kind !== TokenKind::Immediate
        ) {
            throw ParseError::unexpected($token);
        }

        $this->column->defer(
            $this->deferrable,
            $token->kind === TokenKind::Deferred,
            $token->end,
        );

        return new ColumnConstraints($this->host, $this->column, $token->end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
