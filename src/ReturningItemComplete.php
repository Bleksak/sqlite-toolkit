<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Lexer\Token;

final class ReturningItemComplete extends AbstractReturningItem
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_AS) {
            return new ReturningItemAs(
                $this->host,
                $this->items,
                $this->numbering,
                $this->item,
            );
        }

        if (Token::isName($kind)) {
            return new ReturningItemDone(
                $this->host,
                $this->items,
                $this->numbering,
                $this->aliased(ExpressionPath::name(
                    $kind,
                    $text,
                    $start,
                    $end,
                )),
            );
        }

        return $this->endOfList($kind, $text, $start, $end);
    }
}
