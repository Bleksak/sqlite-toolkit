<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\BlobLiteral;
use Bleksak\SqliteToolkit\Ast\CurrentTime;
use Bleksak\SqliteToolkit\Ast\Enum\CurrentTimeKind;
use Bleksak\SqliteToolkit\Ast\FloatLiteral;
use Bleksak\SqliteToolkit\Ast\IntegerLiteral;
use Bleksak\SqliteToolkit\Ast\NullLiteral;
use Bleksak\SqliteToolkit\Ast\StringLiteral;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ExpressionTerm
{
    private function __construct() {}

    /**
     * A set rather than a match, because matching a kind against
     * constants from another class costs one comparison per arm.
     *
     * @var array<Token::KIND_*, true>
     */
    public const array KINDS = [
        Token::KIND_INTEGER => true,
        Token::KIND_REAL => true,
        Token::KIND_STRING_LITERAL => true,
        Token::KIND_BLOB => true,
        Token::KIND_NULL => true,
        Token::KIND_TRUE => true,
        Token::KIND_FALSE => true,
        Token::KIND_VARIABLE => true,
        Token::KIND_CURRENT_DATE => true,
        Token::KIND_CURRENT_TIME => true,
        Token::KIND_CURRENT_TIMESTAMP => true,
    ];

    /** @param Token::KIND_* $kind */
    public static function isTerm(int $kind): bool
    {
        return self::KINDS[$kind] ?? false;
    }

    public static function of(
        int $kind,
        string $text,
        int $start,
        int $end,
        ParameterNumbering $numbering,
    ): AbstractExpr {
        return match ($kind) {
            Token::KIND_INTEGER => new IntegerLiteral(
                value: $text,
                start: $start,
                end: $end,
            ),
            Token::KIND_REAL => new FloatLiteral(
                value: $text,
                start: $start,
                end: $end,
            ),
            Token::KIND_STRING_LITERAL => new StringLiteral(
                value: Token::unquotedText($kind, $text),
                start: $start,
                end: $end,
            ),
            Token::KIND_BLOB => new BlobLiteral(
                hex: \substr($text, 2, -1),
                start: $start,
                end: $end,
            ),
            Token::KIND_NULL => new NullLiteral(start: $start, end: $end),
            Token::KIND_TRUE => new IntegerLiteral(
                value: '1',
                start: $start,
                end: $end,
            ),
            Token::KIND_FALSE => new IntegerLiteral(
                value: '0',
                start: $start,
                end: $end,
            ),
            Token::KIND_VARIABLE => $numbering->parameter(
                $kind,
                $text,
                $start,
                $end,
            ),
            default => new CurrentTime(
                kind: self::currentTimeKind($kind),
                start: $start,
                end: $end,
            ),
        };
    }

    /** @param Token::KIND_* $kind */
    private static function currentTimeKind(int $kind): CurrentTimeKind
    {
        return match ($kind) {
            Token::KIND_CURRENT_DATE => CurrentTimeKind::Date,
            Token::KIND_CURRENT_TIME => CurrentTimeKind::Time,
            Token::KIND_CURRENT_TIMESTAMP => CurrentTimeKind::Timestamp,
            default => throw new \LogicException(\sprintf(
                'unreachable: term token %d',
                $kind,
            )),
        };
    }
}
