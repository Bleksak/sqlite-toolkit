<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The limit expression has been consumed; OFFSET, the comma of
 * the "LIMIT a, b" form, the trailing semicolon, or the end of input
 * is expected.
 */
final class SelectLimitCount extends AbstractCompleteSelect
{
    public function __construct(
        SelectContext $context,
        int $end,
        /** The limit expression, which an offset would follow. */
        public AbstractExpr $count,
    ) {
        parent::__construct($context, $end);
    }

    #[\Override]
    public function next(Token $token): StateInterface
    {
        return match ($token->kind) {
            TokenKind::Offset, TokenKind::Comma => SelectLimitOffsetHost::begin(
                $this->context,
                $this->count,
                $token->end,
            ),
            TokenKind::Semicolon => new SelectSemicolon(
                $this->context,
                $this->end,
            ),
            default => $this->compound($token) ?? $this->endOfSelect($token),
        };
    }
}
