<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\FromSource;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A from-term source has been consumed; its alias, an index
 * hint, the join's ON or USING, a join operator, or the end of the
 * list is expected — in that order.
 */
final class FromSourceComplete extends AbstractFromTerm
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::As) {
            return new FromAs(
                $this->host,
                $this->terms,
                $this->pending,
                $this->numbering,
            );
        }

        // The index hint comes before a bare-word alias: INDEXED is a
        // legal name, but right after a table it always starts a hint.
        $tail = FromTermTail::next($this, $token);

        if ($tail !== null) {
            return $tail;
        }

        if ($token->kind->isName() && !$token->kind->isJoinKeyword()) {
            return new FromAliased(
                $this->host,
                $this->terms,
                $this->pending->withAlias(ExpressionPath::name($token)),
                $this->numbering,
            );
        }

        return $this->joinOrEnd($token, $temporaryAst);
    }

    /**
     * The state a freshly read source reaches.
     *
     * @param list<FromTermContext> $terms
     */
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
