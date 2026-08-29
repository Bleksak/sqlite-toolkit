<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class CreateNameStart implements StateInterface
{
    public function __construct(
        public CreateContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::If) {
            return new CreateIf($this->context, $token->end);
        }

        if (!$token->kind->isName()) {
            throw ParseError::unexpected($token);
        }

        return new CreateNamed(
            $this->context,
            $token->end,
            ExpressionPath::name($token),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
