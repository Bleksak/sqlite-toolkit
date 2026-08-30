<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ExpressionCaseCondition extends AbstractExpressionCase
{
    public function __construct(
        ExpressionStack $stack,
        CaseContext $case,
        public AbstractExpr $condition,
    ) {
        parent::__construct($stack, $case);
    }

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_THEN) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->branch(
            new ExpressionCaseHost(
                $this->stack,
                $this->case,
                CaseSlot::Result,
                $this->condition,
            ),
            $end,
        );
    }
}
