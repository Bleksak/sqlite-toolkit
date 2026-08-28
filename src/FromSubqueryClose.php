<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The select of a subquery in FROM has been consumed; its
 * closing parenthesis is expected.
 */
final class FromSubqueryClose implements StateInterface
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
        /** Offset of the opening parenthesis. */
        public int $start,
        /** The subquery's select. */
        public Select $select,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::RightParen) {
            throw StateMachine::unexpected($token);
        }

        return FromSourceComplete::of(
            $this->host,
            $this->terms,
            $this->numbering,
            $this->join,
            FromSourceFactory::select($this->select, $this->start, $token->end),
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->select->end);
    }
}
