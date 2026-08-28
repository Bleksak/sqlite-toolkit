<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A USING column name has been consumed; the comma before the
 * next one or the closing parenthesis is expected.
 */
final class FromUsingName extends AbstractFromTerm
{
    /**
     * @param list<FromTermContext> $terms
     * @param list<Name> $columns
     */
    public function __construct(
        FromListHostInterface $host,
        array $terms,
        FromTermContext $pending,
        ParameterNumbering $numbering,
        /** The column names read so far. */
        public array $columns,
    ) {
        parent::__construct($host, $terms, $pending, $numbering);
    }

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Comma) {
            return new FromUsingOpen(
                $this->host,
                $this->terms,
                $this->pending,
                $this->numbering,
                $this->columns,
            );
        }

        if ($token->kind !== TokenKind::RightParen) {
            throw StateMachine::unexpected($token);
        }

        $join = $this->pending->join;
        \assert($join !== null);

        return new FromJoined(
            $this->host,
            $this->terms,
            $this->pending->withJoin(
                $join->withUsing($this->columns),
                $token->end,
            ),
            $this->numbering,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->pending->end);
    }
}
