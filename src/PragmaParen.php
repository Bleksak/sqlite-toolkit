<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\UnaryOperator;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Lexer\Token;

final class PragmaParen implements StateInterface
{
    public function __construct(
        public int $start,
        public int $end,
        public Name $name,
        public ?Name $db = null,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_PLUS) {
            return new PragmaParenSign(
                $this->start,
                $end,
                $this->name,
                $this->db,
                UnaryOperator::Plus,
                $start,
            );
        }

        if ($kind === Token::KIND_MINUS) {
            return new PragmaParenSign(
                $this->start,
                $end,
                $this->name,
                $this->db,
                UnaryOperator::Minus,
                $start,
            );
        }

        if (ExpressionTerm::KINDS[$kind] ?? false) {
            return new PragmaParenValue(
                $this->start,
                $end,
                $this->name,
                $this->db,
                ExpressionTerm::of(
                    $kind,
                    $text,
                    $start,
                    $end,
                    new ParameterNumbering(),
                ),
            );
        }

        if (!Token::isKeyword($kind) && $kind !== Token::KIND_IDENTIFIER) {
            throw ParseError::unexpected($text, $start);
        }

        return new PragmaParenValue(
            $this->start,
            $end,
            $this->name,
            $this->db,
            null,
            $text,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
