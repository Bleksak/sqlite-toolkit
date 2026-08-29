<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class AlterTableNamed implements StateInterface
{
    public function __construct(
        public AlterContext $context,
        public int $end,
        public Name $name,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_DOT && $this->context->db === null) {
            $this->context->db = $this->name;

            return new AlterTableDot($this->context, $token->end);
        }

        $this->context->table = $this->name;

        return match ($token->kind) {
            Token::KIND_RENAME => new AlterRename($this->context, $token->end),
            Token::KIND_ADD => new AlterAdd($this->context, $token->end),
            Token::KIND_DROP => new AlterDrop($this->context, $token->end),
            Token::KIND_ALTER => new AlterColumn($this->context, $token->end),
            default => throw ParseError::unexpected($token),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
