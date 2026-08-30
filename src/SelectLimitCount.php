<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Lexer\Token;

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
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return match ($kind) {
            Token::KIND_OFFSET,
            Token::KIND_COMMA,
                => SelectLimitOffsetHost::begin(
                $this->context,
                $this->count,
                $end,
            ),
            Token::KIND_SEMICOLON => new SelectSemicolon(
                $this->context,
                $this->end,
            ),
            default => $this->compound(
                $kind,
                $text,
                $start,
                $end,
            ) ?? $this->endOfSelect($kind, $text, $start, $end),
        };
    }
}
