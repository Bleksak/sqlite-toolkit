<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api USING has been consumed; the opening parenthesis of its column
 * list is expected.
 */
final class FromUsing extends AbstractFromTerm
{
    /** @param list<FromTermContext> $terms */
    public function __construct(
        FromListHostInterface $host,
        array $terms,
        FromTermContext $pending,
        /** The join the condition belongs to. */
        public JoinContext $join,
        ParameterNumbering $numbering,
    ) {
        parent::__construct($host, $terms, $pending, $numbering);
    }

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::LeftParen) {
            throw StateMachine::unexpected($token);
        }

        return new FromUsingOpen(
            $this->host,
            $this->terms,
            $this->pending,
            $this->join,
            $this->numbering,
            [],
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->pending->end);
    }
}
