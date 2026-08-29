<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\FrameKind;
use Bleksak\SqliteParser\Ast\FrameBound;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final class WindowSpecPart
{
    private function __construct() {}

    public static function starts(Token $token): bool
    {
        return match ($token->kind) {
            TokenKind::Partition,
            TokenKind::Order,
            TokenKind::Range,
            TokenKind::Rows,
            TokenKind::Groups,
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
            TokenKind::Range => FrameKind::Range,
            TokenKind::Rows => FrameKind::Rows,
            TokenKind::Groups => FrameKind::Groups,
            default => null,
        };

        if ($kind !== null) {
            $spec->frameKind = $kind;

            return new WindowFrameStart($host, $spec);
        }

        return match ($token->kind) {
            TokenKind::Partition => new WindowPartition($host, $spec),
            TokenKind::Order => new WindowOrder($host, $spec),
            TokenKind::RightParen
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
