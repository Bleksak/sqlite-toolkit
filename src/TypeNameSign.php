<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TypeNameSign extends AbstractTypeName
{
    public function __construct(
        TypeNameHostInterface $host,
        TypeNameContext $type,
        public bool $negative,
    ) {
        parent::__construct($host, $type);
    }

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (
            $token->kind !== TokenKind::Integer
            && $token->kind !== TokenKind::Real
        ) {
            throw ParseError::unexpected($token);
        }

        $value = (int) $token->text;

        return new TypeNameValue(
            $this->host,
            $this->type->withNumber(
                $this->negative ? -$value : $value,
                $token->end,
            ),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->type->end);
    }
}
