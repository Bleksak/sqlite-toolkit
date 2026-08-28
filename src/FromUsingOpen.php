<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A USING column list is open; the next column name is expected.
 * The names are plain "nm" items — identifiers or string literals,
 * never dotted.
 */
final class FromUsingOpen extends AbstractFromTerm
{
    /**
     * @param list<FromTermContext> $terms
     * @param list<Name> $columns
     */
    public function __construct(
        FromListHostInterface $host,
        array $terms,
        FromTermContext $pending,
        /** The join the condition belongs to. */
        public JoinContext $join,
        ParameterNumbering $numbering,
        /** The column names read so far. */
        public array $columns,
    ) {
        parent::__construct($host, $terms, $pending, $numbering);
    }

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new FromUsingName(
            $this->host,
            $this->terms,
            $this->pending,
            $this->join,
            $this->numbering,
            [...$this->columns, ExpressionPath::name($token)],
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->pending->end);
    }
}
