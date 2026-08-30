<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Lexer\Token;

final class TargetTableNamed extends AbstractTargetTable
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_DOT && $this->target->db === null) {
            return new TargetTableDot($this->host, $this->target);
        }

        if ($kind === Token::KIND_AS) {
            return new TargetTableAs($this->host, $this->target);
        }

        $hint = TargetTableHint::next(
            $this->host,
            $this->target,
            $kind,
            $text,
            $start,
            $end,
        );

        if ($hint !== null) {
            return $hint;
        }

        if (Token::isName($kind)) {
            return new TargetTableAliased(
                $this->host,
                $this->target->withAlias(ExpressionPath::name(
                    $kind,
                    $text,
                    $start,
                    $end,
                )),
            );
        }

        return $this->endOfTarget($kind, $text, $start, $end);
    }
}
