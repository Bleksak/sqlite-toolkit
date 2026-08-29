<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Ast\Vacuum;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class VacuumStart extends AbstractStatement
{
    public function __construct(
        public int $start,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Semicolon) {
            return $this->semicolon();
        }

        if ($token->kind === TokenKind::Into) {
            return VacuumIntoHost::begin($this->start, null, $token->end);
        }

        if (!$token->kind->isName()) {
            throw ParseError::unexpected($token);
        }

        return new VacuumDatabase(
            $this->start,
            $token->end,
            ExpressionPath::name($token),
        );
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Vacuum(
            db: null,
            into: null,
            start: $this->start,
            end: $this->end,
        );
    }
}
