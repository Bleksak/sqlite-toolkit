<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\VirtualTableArgument;
use Bleksak\SqliteToolkit\Lexer\Token;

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
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $depth = match ($kind) {
            Token::KIND_LEFT_PAREN => $this->depth + 1,
            Token::KIND_RIGHT_PAREN => $this->depth - 1,
            default => $this->depth,
        };

        if ($depth === 0) {
            return new CreateVirtualComplete(
                $this->context,
                $end,
                $this->module,
                $this->args,
            );
        }

        return new self(
            $this->context,
            $end,
            $this->module,
            [
                ...$this->args,
                VirtualTableArgument::of($kind, $text, $start, $end),
            ],
            $depth,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
