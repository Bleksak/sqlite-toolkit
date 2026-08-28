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
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The literal terms of the expression grammar: numbers, strings,
 * blobs, NULL, the TRUE/FALSE booleans, bound parameters, and the
 * CURRENT_* zero-argument forms.
 *
 * @internal
 */
final class ExpressionTerm
{
    private function __construct() {}

    /** Whether a token kind starts — and completes — a literal term. */
    public static function isTerm(TokenKind $kind): bool
    {
        return match ($kind) {
            TokenKind::Integer,
            TokenKind::Real,
            TokenKind::StringLiteral,
            TokenKind::Blob,
            TokenKind::Null,
            TokenKind::True,
            TokenKind::False,
            TokenKind::Variable,
            TokenKind::CurrentDate,
            TokenKind::CurrentTime,
            TokenKind::CurrentTimestamp,
                => true,
            default => false,
        };
    }

    /**
     * The expression a literal-term token builds. The calling state
     * guarantees isTerm() accepts the token.
     *
     * TRUE/FALSE are the 3.54 boolean literals: 1 and 0.
     */
    public static function of(
        Token $token,
        ParameterNumbering $numbering,
    ): AbstractExpr {
        return match ($token->kind) {
            TokenKind::Integer => new IntegerLiteral(
                value: \str_replace('_', '', $token->text),
                start: $token->start,
                end: $token->end,
            ),
            TokenKind::Real => new FloatLiteral(
                value: \str_replace('_', '', $token->text),
                start: $token->start,
                end: $token->end,
            ),
            TokenKind::StringLiteral => new StringLiteral(
                value: $token->unquoted(),
                start: $token->start,
                end: $token->end,
            ),
            TokenKind::Blob => new BlobLiteral(
                hex: $token->blobHex(),
                start: $token->start,
                end: $token->end,
            ),
            TokenKind::Null => new NullLiteral(
                start: $token->start,
                end: $token->end,
            ),
            TokenKind::True => new IntegerLiteral(
                value: '1',
                start: $token->start,
                end: $token->end,
            ),
            TokenKind::False => new IntegerLiteral(
                value: '0',
                start: $token->start,
                end: $token->end,
            ),
            TokenKind::Variable => $numbering->parameter($token),
            default => new CurrentTime(
                kind: self::currentTimeKind($token->kind),
                start: $token->start,
                end: $token->end,
            ),
        };
    }

    private static function currentTimeKind(TokenKind $kind): CurrentTimeKind
    {
        return match ($kind) {
            TokenKind::CurrentDate => CurrentTimeKind::Date,
            TokenKind::CurrentTime => CurrentTimeKind::Time,
            TokenKind::CurrentTimestamp => CurrentTimeKind::Timestamp,
            default => throw new \LogicException(\sprintf(
                'unreachable: term token %s',
                $kind->value,
            )),
        };
    }
}
