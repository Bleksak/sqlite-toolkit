<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\BinaryOperator;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;

/**
 * Every infix operator of the expression grammar, with its binding
 * strength. This enum is the transition table of the
 * precedence-climbing state machine in Parser::parseInfix.
 *
 * Precedence, loosest first:
 * OR(1) AND(2) comparisons(3) COLLATE(4) ->>(5) ||(6) ->(7) |(8) &(9)
 * <<>>(10) +-(11) star/slash/percent(12).
 */
enum InfixKind
{
    case Or;
    case And;
    case Equal;
    case NotEqual;
    case Less;
    case LessEqual;
    case Greater;
    case GreaterEqual;
    case Is;
    case IsNull;
    case IsNotNull;
    case In;
    case Between;
    case Like;
    case Glob;
    case Regexp;
    case Match;
    case Collate;
    case ArrowArrow;
    case Concat;
    case Arrow;
    case BitOr;
    case BitAnd;
    case ShiftLeft;
    case ShiftRight;
    case Plus;
    case Minus;
    case Multiply;
    case Divide;
    case Modulo;

    /** Comparison level: =, <, >, IS, IN, BETWEEN, LIKE and friends. */
    public const int CMP = 3;

    /** COLLATE level: operand level of the comparison forms. */
    public const int COLLATE = 4;

    /** The operator a token starts, or null. Pointer resolves by text. */
    public static function of(TokenKind $kind, string $text): ?self
    {
        if ($kind === TokenKind::Pointer) {
            return match ($text) {
                '->>' => self::ArrowArrow,
                '->' => self::Arrow,
                default => null,
            };
        }

        return match ($kind) {
            TokenKind::Or => self::Or,
            TokenKind::And => self::And,
            TokenKind::Equal => self::Equal,
            TokenKind::NotEqual => self::NotEqual,
            TokenKind::LessThan => self::Less,
            TokenKind::LessEqual => self::LessEqual,
            TokenKind::GreaterThan => self::Greater,
            TokenKind::GreaterEqual => self::GreaterEqual,
            TokenKind::Is => self::Is,
            TokenKind::Isnull => self::IsNull,
            TokenKind::Notnull => self::IsNotNull,
            TokenKind::In => self::In,
            TokenKind::Between => self::Between,
            TokenKind::Like => self::Like,
            TokenKind::Glob => self::Glob,
            TokenKind::Regexp => self::Regexp,
            TokenKind::Match => self::Match,
            TokenKind::Collate => self::Collate,
            TokenKind::Concat => self::Concat,
            TokenKind::BitOr => self::BitOr,
            TokenKind::BitAnd => self::BitAnd,
            TokenKind::LeftShift => self::ShiftLeft,
            TokenKind::RightShift => self::ShiftRight,
            TokenKind::Plus => self::Plus,
            TokenKind::Minus => self::Minus,
            TokenKind::Star => self::Multiply,
            TokenKind::Slash => self::Divide,
            TokenKind::Percent => self::Modulo,
            default => null,
        };
    }

    /**
     * The form negated by `NOT <op>` (NOT IN, NOT BETWEEN, NOT LIKE…),
     * or null when NOT does not start a negated operator.
     */
    public static function negatedForm(TokenKind $kind): ?self
    {
        return match ($kind) {
            TokenKind::In => self::In,
            TokenKind::Between => self::Between,
            TokenKind::Match => self::Match,
            TokenKind::Like => self::Like,
            TokenKind::Glob => self::Glob,
            TokenKind::Regexp => self::Regexp,
            default => null,
        };
    }

    /** Binding strength; higher binds tighter. */
    public function prec(): int
    {
        return match ($this) {
            self::Or => 1,
            self::And => 2,
            self::Equal,
            self::NotEqual,
            self::Less,
            self::LessEqual,
            self::Greater,
            self::GreaterEqual,
            self::Is,
            self::IsNull,
            self::IsNotNull,
            self::In,
            self::Between,
            self::Like,
            self::Glob,
            self::Regexp,
            self::Match,
                => self::CMP,
            self::Collate => self::COLLATE,
            self::ArrowArrow => 5,
            self::Concat => 6,
            self::Arrow => 7,
            self::BitOr => 8,
            self::BitAnd => 9,
            self::ShiftLeft, self::ShiftRight => 10,
            self::Plus, self::Minus => 11,
            self::Multiply, self::Divide, self::Modulo => 12,
        };
    }

    /** The uniform binary operator this kind builds, if it is uniform. */
    public function toBinaryOperator(): ?BinaryOperator
    {
        return match ($this) {
            self::Or => BinaryOperator::Or,
            self::And => BinaryOperator::And,
            self::Equal => BinaryOperator::Equal,
            self::NotEqual => BinaryOperator::NotEqual,
            self::Less => BinaryOperator::Less,
            self::LessEqual => BinaryOperator::LessEqual,
            self::Greater => BinaryOperator::Greater,
            self::GreaterEqual => BinaryOperator::GreaterEqual,
            self::ArrowArrow => BinaryOperator::ArrowArrow,
            self::Concat => BinaryOperator::Concat,
            self::Arrow => BinaryOperator::Arrow,
            self::BitOr => BinaryOperator::BitOr,
            self::BitAnd => BinaryOperator::BitAnd,
            self::ShiftLeft => BinaryOperator::ShiftLeft,
            self::ShiftRight => BinaryOperator::ShiftRight,
            self::Plus => BinaryOperator::Plus,
            self::Minus => BinaryOperator::Minus,
            self::Multiply => BinaryOperator::Multiply,
            self::Divide => BinaryOperator::Divide,
            self::Modulo => BinaryOperator::Modulo,
            default => null,
        };
    }
}
