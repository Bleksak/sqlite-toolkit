<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\FrameKind;
use Bleksak\SqliteParser\Ast\FrameBound;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final class WindowSpecPart
{
    private function __construct() {}

    public static function starts(Token $token): bool
    {
        return match ($token->kind) {
            Token::KIND_PARTITION,
            Token::KIND_ORDER,
            Token::KIND_RANGE,
            Token::KIND_ROWS,
            Token::KIND_GROUPS,
                => true,
            default => false,
        };
    }

    public static function next(
        WindowSpecHostInterface $host,
        WindowSpecContext $spec,
        Token $token,
    ): ?StateInterface {
        $kind = match ($token->kind) {
            Token::KIND_RANGE => FrameKind::Range,
            Token::KIND_ROWS => FrameKind::Rows,
            Token::KIND_GROUPS => FrameKind::Groups,
            default => null,
        };

        if ($kind !== null) {
            $spec->frameKind = $kind;

            return new WindowFrameStart($host, $spec);
        }

        return match ($token->kind) {
            Token::KIND_PARTITION => new WindowPartition($host, $spec),
            Token::KIND_ORDER => new WindowOrder($host, $spec),
            Token::KIND_RIGHT_PAREN
                => $host->completeWindowSpec($spec->toWindowSpec($token->end)),
            default => null,
        };
    }

    public static function bound(
        WindowSpecHostInterface $host,
        WindowSpecContext $spec,
        FrameBound $bound,
        bool $between,
        bool $second,
    ): StateInterface {
        if ($second) {
            $spec->frameEnd = $bound;

            return new WindowFrameComplete($host, $spec);
        }

        $spec->frameStart = $bound;

        return $between
            ? new WindowFrameAnd($host, $spec)
            : new WindowFrameComplete($host, $spec);
    }
}
