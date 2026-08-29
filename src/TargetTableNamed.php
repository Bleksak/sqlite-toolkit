<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TargetTableNamed extends AbstractTargetTable
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_DOT && $this->target->db === null) {
            return new TargetTableDot($this->host, $this->target);
        }

        if ($token->kind === Token::KIND_AS) {
            return new TargetTableAs($this->host, $this->target);
        }

        $hint = TargetTableHint::next($this->host, $this->target, $token);

        if ($hint !== null) {
            return $hint;
        }

        if (Token::isName($token->kind)) {
            return new TargetTableAliased(
                $this->host,
                $this->target->withAlias(ExpressionPath::name($token)),
            );
        }

        return $this->endOfTarget($token);
    }
}
