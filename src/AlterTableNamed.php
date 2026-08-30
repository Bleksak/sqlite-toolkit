<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Lexer\Token;

final class AlterTableNamed implements StateInterface
{
    public function __construct(
        public AlterContext $context,
        public int $end,
        public Name $name,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_DOT && $this->context->db === null) {
            $this->context->db = $this->name;

            return new AlterTableDot($this->context, $end);
        }

        $this->context->table = $this->name;

        return match ($kind) {
            Token::KIND_RENAME => new AlterRename($this->context, $end),
            Token::KIND_ADD => new AlterAdd($this->context, $end),
            Token::KIND_DROP => new AlterDrop($this->context, $end),
            Token::KIND_ALTER => new AlterColumn($this->context, $end),
            default => throw ParseError::unexpected($text, $start),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
