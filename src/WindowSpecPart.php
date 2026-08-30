<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\Enum\FrameKind;
use Bleksak\SqliteToolkit\Ast\FrameBound;
use Bleksak\SqliteToolkit\Lexer\Token;

final class WindowSpecPart
{
    private function __construct() {}

    public static function starts(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): bool {
        return match ($kind) {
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
        int $kind,
        string $text,
        int $start,
        int $end,
    ): ?StateInterface {
        $frameKind = match ($kind) {
            Token::KIND_RANGE => FrameKind::Range,
            Token::KIND_ROWS => FrameKind::Rows,
            Token::KIND_GROUPS => FrameKind::Groups,
            default => null,
        };

        if ($frameKind !== null) {
            $spec->frameKind = $frameKind;

            return new WindowFrameStart($host, $spec);
        }

        return match ($kind) {
            Token::KIND_PARTITION => new WindowPartition($host, $spec),
            Token::KIND_ORDER => new WindowOrder($host, $spec),
            Token::KIND_RIGHT_PAREN
                => $host->completeWindowSpec($spec->toWindowSpec($end)),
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
