<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class SelectGroup implements StateInterface
{
    public function __construct(
        public SelectContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::By) {
            throw ParseError::unexpected($token);
        }

        return ExpressionListItemHost::begin(
            new SelectGroupHost($this->context),
            [],
            $this->context->numbering,
            $token->end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
