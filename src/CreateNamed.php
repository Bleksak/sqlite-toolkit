<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class CreateNamed implements StateInterface
{
    public function __construct(
        public CreateContext $context,
        public int $end,
        public Name $name,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Dot && $this->context->db === null) {
            $this->context->db = $this->name;

            return new CreateNameDot($this->context, $token->end);
        }

        $this->context->name = $this->name;

        return CreateBody::of($this->context, $token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
