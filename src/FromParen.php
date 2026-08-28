<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api An opening parenthesis of a from-term has been consumed. It
 * holds either a subquery or a join of its own, decided by whether
 * the next token starts a select.
 */
final class FromParen implements StateInterface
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
        /** Offset just after it. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Select) {
            return NestedSelect::begin(
                new FromSubqueryHost(
                    $this->host,
                    $this->terms,
                    $this->numbering,
                    $this->join,
                    $this->start,
                ),
                $this->numbering,
            )->next($token, $temporaryAst);
        }

        return new FromStart(
            new FromParenHost(
                $this->host,
                $this->terms,
                $this->numbering,
                $this->join,
                $this->start,
            ),
            [],
            $this->numbering,
            null,
            $this->end,
        )->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
