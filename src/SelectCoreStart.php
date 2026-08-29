<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class SelectCoreStart implements StateInterface
{
    public function __construct(
        public SelectContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        return match ($token->kind) {
            TokenKind::All => $this->modifier(Distinct::All, $token),
            TokenKind::Distinct => $this->modifier(Distinct::Distinct, $token),
            default => SelectItemHost::begin($this->context, $this->end)->next(
                $token,
            ),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }

    private function modifier(Distinct $distinct, Token $token): StateInterface
    {
        $this->context->distinct = $distinct;

        return $distinct === Distinct::All
            ? new SelectAllStart($this->context, $token->end)
            : new SelectDistinctStart($this->context, $token->end);
    }
}
