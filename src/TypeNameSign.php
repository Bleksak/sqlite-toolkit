<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The sign of a type's precision or scale has been consumed; the
 * number is expected.
 */
final class TypeNameSign extends AbstractTypeName
{
    public function __construct(
        TypeNameHostInterface $host,
        TypeNameContext $type,
        /** Whether the sign was a minus. */
        public bool $negative,
    ) {
        parent::__construct($host, $type);
    }

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (
            $token->kind !== TokenKind::Integer
            && $token->kind !== TokenKind::Real
        ) {
            throw StateMachine::unexpected($token);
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
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->type->end);
    }
}
