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

/** @internal */
final class ExpressionTerm
{
    private function __construct() {}

    /**
     * Keyed by token kind so a term is recognised with one lookup rather
     * than a walk down a dozen enum comparisons.
     *
     * @var array<string, true>
     */
    private const array KINDS = [
        TokenKind::Integer->value => true,
        TokenKind::Real->value => true,
        TokenKind::StringLiteral->value => true,
        TokenKind::Blob->value => true,
        TokenKind::Null->value => true,
        TokenKind::True->value => true,
        TokenKind::False->value => true,
        TokenKind::Variable->value => true,
        TokenKind::CurrentDate->value => true,
        TokenKind::CurrentTime->value => true,
        TokenKind::CurrentTimestamp->value => true,
    ];

    public static function isTerm(TokenKind $kind): bool
    {
        return self::KINDS[$kind->value] ?? false;
    }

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
