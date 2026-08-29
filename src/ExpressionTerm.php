<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\BlobLiteral;
use Bleksak\SqliteParser\Ast\CurrentTime;
use Bleksak\SqliteParser\Ast\Enum\CurrentTimeKind;
use Bleksak\SqliteParser\Ast\FloatLiteral;
use Bleksak\SqliteParser\Ast\IntegerLiteral;
use Bleksak\SqliteParser\Ast\NullLiteral;
use Bleksak\SqliteParser\Ast\StringLiteral;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final class ExpressionTerm
{
    private function __construct() {}

    /**
     * A set rather than a match, because matching a kind against
     * constants from another class costs one comparison per arm.
     *
     * @var array<Token::KIND_*, true>
     */
    private const array KINDS = [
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
        Token $token,
        ParameterNumbering $numbering,
    ): AbstractExpr {
        return match ($token->kind) {
            Token::KIND_INTEGER => new IntegerLiteral(
                value: \str_replace('_', '', $token->text),
                start: $token->start,
                end: $token->end,
            ),
            Token::KIND_REAL => new FloatLiteral(
                value: \str_replace('_', '', $token->text),
                start: $token->start,
                end: $token->end,
            ),
            Token::KIND_STRING_LITERAL => new StringLiteral(
                value: $token->unquoted(),
                start: $token->start,
                end: $token->end,
            ),
            Token::KIND_BLOB => new BlobLiteral(
                hex: $token->blobHex(),
                start: $token->start,
                end: $token->end,
            ),
            Token::KIND_NULL => new NullLiteral(
                start: $token->start,
                end: $token->end,
            ),
            Token::KIND_TRUE => new IntegerLiteral(
                value: '1',
                start: $token->start,
                end: $token->end,
            ),
            Token::KIND_FALSE => new IntegerLiteral(
                value: '0',
                start: $token->start,
                end: $token->end,
            ),
            Token::KIND_VARIABLE => $numbering->parameter($token),
            default => new CurrentTime(
                kind: self::currentTimeKind($token->kind),
                start: $token->start,
                end: $token->end,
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
