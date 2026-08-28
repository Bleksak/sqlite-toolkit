<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A select nested in something else is expected: a subquery, a
 * CTE body, or a compound term. Only SELECT starts one for now.
 */
final class NestedSelect implements StateInterface
{
    public function __construct(
        /** Where the finished select goes. */
        public SelectHostInterface $host,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::Select) {
            throw StateMachine::unexpected($token);
        }

        return new SelectCoreStart(
            new SelectContext(
                start: $token->start,
                numbering: $this->numbering,
                host: $this->host,
            ),
            $token->end,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete(0);
    }

    /** The state in which a nested select is expected. */
    public static function begin(
        SelectHostInterface $host,
        ParameterNumbering $numbering,
    ): self {
        return new self($host, $numbering);
    }
}
