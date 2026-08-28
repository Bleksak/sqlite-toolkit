<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The table name of an "IN table" right-hand side has been
 * consumed. A dot qualifies it with a database name; anything else
 * settles the IN and continues in operator position.
 */
final class ExpressionInTable implements StateInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
        /** The left operand of the IN. */
        public AbstractExpr $left,
        /** Whether the IN is negated. */
        public bool $not,
        /** The table-name token. */
        public Token $table,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::LeftParen) {
            return ExpressionInFunctionHost::begin(
                $this->stack,
                $this->host,
                $this->left,
                $this->not,
                $this->table,
                null,
                $token,
            );
        }

        if ($token->kind === TokenKind::Dot) {
            return new ExpressionInTableDot(
                $this->stack,
                $this->host,
                $this->left,
                $this->not,
                $this->table,
                $token->end,
            );
        }

        return $this->settled()->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        return $this->settled()->build($temporaryAst);
    }

    /** The operator-position state this unqualified table reaches. */
    private function settled(): ExpressionOperator
    {
        $this->stack->pushOperand(ExpressionInTableBuilder::of(
            $this->left,
            $this->not,
            $this->table,
            null,
        ));

        return new ExpressionOperator(
            $this->stack,
            $this->host,
            $this->table->end,
        );
    }
}
