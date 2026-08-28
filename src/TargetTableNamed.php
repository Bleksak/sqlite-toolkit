<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The target table name has been consumed. A dot makes it the
 * database and the next name the table; AS or a bare name is an
 * alias; INDEXED or NOT starts an index hint.
 */
final class TargetTableNamed extends AbstractTargetTable
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Dot && $this->target->db === null) {
            return new TargetTableDot($this->host, $this->target);
        }

        if ($token->kind === TokenKind::As) {
            return new TargetTableAs($this->host, $this->target);
        }

        $hint = TargetTableHint::next($this->host, $this->target, $token);

        if ($hint !== null) {
            return $hint;
        }

        if ($token->kind->isName()) {
            return new TargetTableAliased(
                $this->host,
                $this->target->withAlias(ExpressionPath::name($token)),
            );
        }

        return $this->endOfTarget($token, $temporaryAst);
    }
}
