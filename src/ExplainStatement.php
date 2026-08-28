<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Explain;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The statement being explained is being read. Every token goes
 * to the statement's own machine; only what it finally builds is
 * wrapped in the Explain node.
 */
final class ExplainStatement implements StateInterface
{
    public function __construct(
        /** Offset of the EXPLAIN keyword. */
        public int $start,
        /** Whether QUERY PLAN was given. */
        public bool $queryPlan,
        /** The state of the statement being explained. */
        public StateInterface $inner,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return new self(
            $this->start,
            $this->queryPlan,
            $this->inner->next($token, $temporaryAst),
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        $statement = $this->inner->build($temporaryAst);

        if (!$statement instanceof StatementInterface) {
            throw new \LogicException(
                'unreachable: the statement being explained is not a statement',
            );
        }

        return new Explain(
            queryPlan: $this->queryPlan,
            statement: $statement,
            start: $this->start,
            end: $statement->end,
        );
    }
}
