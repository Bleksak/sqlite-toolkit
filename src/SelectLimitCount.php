<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class SelectLimitCount extends AbstractCompleteSelect
{
    public function __construct(
        SelectContext $context,
        int $end,
        public AbstractExpr $count,
    ) {
        parent::__construct($context, $end);
    }

    #[\Override]
    public function next(Token $token): StateInterface
    {
        return match ($token->kind) {
            Token::KIND_OFFSET,
            Token::KIND_COMMA,
                => SelectLimitOffsetHost::begin(
                $this->context,
                $this->count,
                $token->end,
            ),
            Token::KIND_SEMICOLON => new SelectSemicolon(
                $this->context,
                $this->end,
            ),
            default => $this->compound($token) ?? $this->endOfSelect($token),
        };
    }
}
