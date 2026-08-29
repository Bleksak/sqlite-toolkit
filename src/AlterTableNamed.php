<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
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
        if ($token->kind === TokenKind::Dot && $this->context->db === null) {
            $this->context->db = $this->name;

            return new AlterTableDot($this->context, $token->end);
        }

        $this->context->table = $this->name;

        return match ($token->kind) {
            TokenKind::Rename => new AlterRename($this->context, $token->end),
            TokenKind::Add => new AlterAdd($this->context, $token->end),
            TokenKind::Drop => new AlterDrop($this->context, $token->end),
            TokenKind::Alter => new AlterColumn($this->context, $token->end),
            default => throw ParseError::unexpected($token),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
