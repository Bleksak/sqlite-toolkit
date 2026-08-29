<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class UpdateStart implements StateInterface
{
    public function __construct(
        public UpdateContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Or) {
            return new UpdateOr($this->context, $token->end);
        }

        return new TargetTableStart(
            new UpdateTargetHost($this->context),
            $this->end,
        )->next($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
