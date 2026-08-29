<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class InsertUpsertUpdate implements StateInterface
{
    public function __construct(
        public InsertContext $context,
        public UpsertContext $upsert,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::Set) {
            throw ParseError::unexpected($token);
        }

        return new SetListStart(
            new UpsertSetHost($this->context, $this->upsert, $token->end),
            $this->context->numbering,
            $token->end,
            [],
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
