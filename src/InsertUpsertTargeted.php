<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class InsertUpsertTargeted implements StateInterface
{
    public function __construct(
        public InsertContext $context,
        public UpsertContext $upsert,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Where) {
            return UpsertTargetWhereHost::begin(
                $this->context,
                $this->upsert,
                $token->end,
            );
        }

        if ($token->kind !== TokenKind::Do) {
            throw ParseError::unexpected($token);
        }

        return new InsertUpsertDo($this->context, $this->upsert, $token->end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
