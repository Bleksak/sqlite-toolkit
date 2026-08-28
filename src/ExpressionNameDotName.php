<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api Two parts of a qualified column reference have been consumed.
 * A second dot makes it the "db.table.column" form; anything else
 * settles it as "table.column" and continues in operator position.
 */
final class ExpressionNameDotName implements StateInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
        /** The name token before the dot. */
        public Token $first,
        /** The name token after the dot. */
        public Token $second,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Dot) {
            return new ExpressionNameDotNameDot(
                $this->stack,
                $this->host,
                $this->first,
                $this->second,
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

    /** The operator-position state this two-part path reaches. */
    private function settled(): ExpressionOperator
    {
        $this->stack->pushOperand(ExpressionPath::path(
            $this->first,
            $this->second,
        ));

        return new ExpressionOperator(
            $this->stack,
            $this->host,
            $this->second->end,
        );
    }
}
