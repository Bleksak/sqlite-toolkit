<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Begin;
use Bleksak\SqliteParser\Ast\Enum\BeginMode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class BeginTransaction extends AbstractStatement
{
    public function __construct(
        public int $start,
        public int $end,
        public BeginMode $mode = BeginMode::Deferred,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Semicolon) {
            return $this->semicolon();
        }

        if (!$token->kind->isName()) {
            throw ParseError::unexpected($token);
        }

        return new BeginNamed(
            $this->start,
            $token->end,
            $this->mode,
            ExpressionPath::name($token),
        );
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Begin(
            mode: $this->mode,
            name: null,
            start: $this->start,
            end: $this->end,
        );
    }
}
