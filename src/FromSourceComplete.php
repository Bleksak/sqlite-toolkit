<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\FromSource;
use Bleksak\SqliteToolkit\Lexer\Token;

final class FromSourceComplete extends AbstractFromTerm
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_AS) {
            return new FromAs(
                $this->host,
                $this->terms,
                $this->pending,
                $this->numbering,
            );
        }

        $tail = FromTermTail::next($this, $kind, $text, $start, $end);

        if ($tail !== null) {
            return $tail;
        }

        if (Token::isName($kind) && !Token::isJoinKeyword($kind)) {
            return new FromAliased(
                $this->host,
                $this->terms,
                $this->pending->withAlias(ExpressionPath::name(
                    $kind,
                    $text,
                    $start,
                    $end,
                )),
                $this->numbering,
            );
        }

        return $this->joinOrEnd($kind, $text, $start, $end);
    }

    /** @param list<FromTermContext> $terms */
    public static function of(
        FromListHostInterface $host,
        array $terms,
        ParameterNumbering $numbering,
        ?JoinContext $join,
        FromSource $source,
    ): self {
        return new self(
            $host,
            $terms,
            new FromTermContext($source, $source->end, join: $join),
            $numbering,
        );
    }
}
