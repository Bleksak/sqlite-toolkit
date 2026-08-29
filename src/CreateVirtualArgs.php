<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\VirtualTableArgument;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class CreateVirtualArgs implements StateInterface
{
    /** @param list<VirtualTableArgument> $args */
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
            Token::KIND_LEFT_PAREN => $this->depth + 1,
            Token::KIND_RIGHT_PAREN => $this->depth - 1,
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
            [...$this->args, VirtualTableArgument::of($token)],
            $depth,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
