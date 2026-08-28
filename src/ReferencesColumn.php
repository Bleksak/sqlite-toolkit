<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A referenced column has been consumed; the comma before the
 * next one or the closing parenthesis is expected.
 */
final class ReferencesColumn implements StateInterface
{
    public function __construct(
        /** Where the finished clause goes. */
        public ReferencesHostInterface $host,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The clause read so far. */
        public ForeignKeyContext $key,
        /** @var list<Name> The referenced columns so far. */
        public array $columns,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Comma) {
            return new ReferencesColumns(
                $this->host,
                $token->end,
                $this->key,
                $this->columns,
            );
        }

        if ($token->kind !== TokenKind::RightParen) {
            throw StateMachine::unexpected($token);
        }

        return new ReferencesTable(
            $this->host,
            $token->end,
            $this->key->withColumns($this->columns),
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
