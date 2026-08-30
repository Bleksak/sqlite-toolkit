<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Lexer\Token;

final class CreateNamed implements StateInterface
{
    public function __construct(
        public CreateContext $context,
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

            return new CreateNameDot($this->context, $end);
        }

        $this->context->name = $this->name;

        return CreateBody::of($this->context, $kind, $text, $start, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
