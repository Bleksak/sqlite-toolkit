<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class CreateVirtualArgs implements StateInterface
{
    /** @param list<Token> $args */
    public function __construct(
        public CreateContext $context,
        public int $end,
        public Name $module,
        public array $args,
        public int $depth,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        $depth = match ($token->kind) {
            TokenKind::LeftParen => $this->depth + 1,
            TokenKind::RightParen => $this->depth - 1,
            default => $this->depth,
        };

        if ($depth === 0) {
            return new CreateVirtualComplete(
                $this->context,
                $token->end,
                $this->module,
                $this->args,
            );
        }

        return new self(
            $this->context,
            $token->end,
            $this->module,
            [...$this->args, $token],
            $depth,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
