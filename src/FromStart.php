<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A from-term source is expected: a table name, possibly
 * database-qualified or a table-valued function, or a parenthesis
 * holding a select or a join.
 */
final class FromStart implements StateInterface
{
    /** @param list<FromTermContext> $terms */
    public function __construct(
        /** Where the finished list goes. */
        public FromListHostInterface $host,
        /** The terms completed so far. */
        public array $terms,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** The join that attaches this term; null for the first. */
        public ?JoinContext $join,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::LeftParen) {
            return new FromParen(
                $this->host,
                $this->terms,
                $this->numbering,
                $this->join,
                $token->start,
                $token->end,
            );
        }

        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new FromName(
            $this->host,
            $this->terms,
            $this->numbering,
            $this->join,
            $token,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
