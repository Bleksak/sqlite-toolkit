<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\ParseError;

final readonly class Lexer implements LexerInterface
{
    /** @var array<string, TokenKind> */
    private const array WORDS = Token::KEYWORDS
        + [
            TokenKind::True->value => TokenKind::True,
            TokenKind::False->value => TokenKind::False,
        ];

    private const int CHUNK_SIZE = 1024;

    public function __construct(
        private string $sql,
    ) {}

    /** @return \Generator<int, list<Token>, mixed, mixed> */
    #[\Override]
    public function tokenChunks(): \Generator
    {
        $sql = $this->sql;
        $len = \strlen($sql);
        $pos = 0;
        /** @var Token|null $prev */
        $prev = null;
        /** @var list<Token> $tokens */
        $tokens = [];

        if (\strncmp($sql, "\xEF\xBB\xBF", 3) === 0) {
            $pos = 3;
        }

        while ($pos < $len) {
            $pos += \strspn($sql, " \t\n\v\f\r", $pos);

            if ($pos >= $len) {
                break;
            }

            $c = $sql[$pos];

            if ($c === '-' && \substr($sql, $pos, 2) === '--') {
                $pos = $this->skipLineComment($sql, $len, $pos);

                continue;
            }

            if ($c === '/' && \substr($sql, $pos, 2) === '/*') {
                $pos = $this->skipBlockComment($sql, $len, $pos);

                continue;
            }

            if (
                ($c === 'X' || $c === 'x')
                && ($pos + 1) < $len
                && $sql[$pos + 1] === "'"
            ) {
                $token = $this->scanBlob($sql, $len, $pos);
            } elseif (Token::isIdentStart($c)) {
                $token = $this->scanWord($sql, $len, $pos, $prev);
            } elseif (
                $c >= '0' && $c <= '9'
                || $c === '.'
                && ($pos + 1) < $len
                && \ctype_digit($sql[$pos + 1])
            ) {
                $token = $this->scanNumber($sql, $len, $pos);
            } elseif (
                $c === '?'
                || $c === ':'
                || $c === '@'
                || $c === '$'
                || $c === '#'
            ) {
                $token = $this->scanVariable($sql, $len, $pos);
            } elseif ($c === "'" || $c === '"' || $c === '`') {
                $token = $this->scanQuoted($sql, $len, $pos);
            } elseif ($c === '[') {
                $token = $this->scanBracket($sql, $len, $pos);
            } else {
                $token = $this->scanOperator(
                    $sql,
                    $len,
                    $pos,
                ) ?? throw new ParseError(
                        \sprintf('unrecognized token: %s', $c),
                        $pos,
                        $c,
                    );
            }

            $pos = $token->end;
            $prev = $token;
            $tokens[] = $token;

            if (\count($tokens) === self::CHUNK_SIZE) {
                yield $tokens;

                $tokens = [];
            }
        }

        if ($tokens !== []) {
            yield $tokens;
        }
    }

    /** @return \Generator<int, Token, mixed, mixed> */
    #[\Override]
    public function tokens(): \Generator
    {
        foreach ($this->tokenChunks() as $chunk) {
            foreach ($chunk as $token) {
                yield $token;
            }
        }
    }

    private function scanWord(
        string $sql,
        int $len,
        int $pos,
        ?Token $prev,
    ): Token {
        $end = Token::scanEnd($sql, $pos + 1);
        $text = \substr($sql, $pos, $end - $pos);
        $kind = self::WORDS[\strtolower($text)] ?? TokenKind::Identifier;

        if (
            $kind === TokenKind::Window
            || $kind === TokenKind::Over
            || $kind === TokenKind::Filter
        ) {
            $kind = $this->isContextKeyword($kind, $prev, $sql, $len, $end)
                ? $kind
                : TokenKind::Identifier;
        }

        return new Token($kind, $text, $pos, $end);
    }

    private function isContextKeyword(
        TokenKind $kind,
        ?Token $prev,
        string $sql,
        int $len,
        int $pos,
    ): bool {
        if ($kind === TokenKind::Filter) {
            return (
                $prev?->kind === TokenKind::RightParen
                && $this->peek($sql, $len, $pos)->kind === TokenKind::LeftParen
            );
        }

        if ($kind === TokenKind::Over) {
            $next = $this->peek($sql, $len, $pos)->kind;

            return (
                $prev?->kind === TokenKind::RightParen
                && (
                    $next === TokenKind::LeftParen
                    || $next === TokenKind::Identifier
                )
            );
        }

        if ($kind !== TokenKind::Window) {
            return false;
        }

        $name = $this->peek($sql, $len, $pos);

        if ($name->kind !== TokenKind::Identifier) {
            return false;
        }

        return $this->peek($sql, $len, $name->end)->kind === TokenKind::As;
    }

    private function peek(string $sql, int $len, int $pos): Peek
    {
        $pos = $this->skipTrivia($sql, $len, $pos);

        if ($pos >= $len) {
            return new Peek(null, $pos);
        }

        $c = $sql[$pos];

        if ($c === '(') {
            return new Peek(TokenKind::LeftParen, $pos);
        }

        if (Token::isIdentStart($c)) {
            $blob =
                ($c === 'X' || $c === 'x')
                && ($pos + 1) < $len
                && $sql[$pos + 1] === "'";

            if (!$blob) {
                $end = Token::scanEnd($sql, $pos + 1);
                $word = \strtolower(\substr($sql, $pos, $end - $pos));

                return new Peek(
                    Token::KEYWORDS[$word] ?? TokenKind::Identifier,
                    $end,
                );
            }
        }

        return new Peek(null, $pos);
    }

    private function skipTrivia(string $sql, int $len, int $pos): int
    {
        while ($pos < $len) {
            $c = $sql[$pos];
            if (
                $c === ' '
                || $c === "\t"
                || $c === "\n"
                || $c === "\v"
                || $c === "\f"
                || $c === "\r"
            ) {
                $pos++;

                continue;
            }

            if ($c === '-' && \substr($sql, $pos, 2) === '--') {
                $pos = $this->skipLineComment($sql, $len, $pos);

                continue;
            }

            if ($c === '/' && \substr($sql, $pos, 2) === '/*') {
                $pos = $this->skipBlockComment($sql, $len, $pos);

                continue;
            }

            break;
        }

        return $pos;
    }

    private function scanNumber(string $sql, int $len, int $start): Token
    {
        $pos = $start;
        $sawDot = false;
        $sawExp = false;
        $sawHex = false;

        if (
            $sql[$pos] === '0'
            && ($pos + 1) < $len
            && ($sql[$pos + 1] === 'x' || $sql[$pos + 1] === 'X')
        ) {
            $sawHex = true;
            $pos += 2;
            $bodyStart = $pos;
            while (
                $pos < $len
                && (\ctype_xdigit($sql[$pos]) || $sql[$pos] === '_')
            ) {
                $pos++;
            }
            if (
                $pos === $bodyStart
                || $sql[$bodyStart] === '_'
                || $sql[$pos - 1] === '_'
            ) {
                $text = \substr($sql, $start, $pos - $start);
                throw new ParseError(
                    \sprintf('unrecognized token: %s', $text),
                    $start,
                    $text,
                );
            }
        } else {
            while (
                $pos < $len
                && (\ctype_digit($sql[$pos]) || $sql[$pos] === '_')
            ) {
                $pos++;
            }

            if ($pos < $len && $sql[$pos] === '.') {
                $sawDot = true;
                $pos++;
                while (
                    $pos < $len
                    && (\ctype_digit($sql[$pos]) || $sql[$pos] === '_')
                ) {
                    $pos++;
                }
            }
        }

        if (
            !$sawHex
            && $pos < $len
            && ($sql[$pos] === 'e' || $sql[$pos] === 'E')
        ) {
            $k = $pos + 1;
            if ($k < $len && ($sql[$k] === '+' || $sql[$k] === '-')) {
                $k++;
            }
            if ($k < $len && (\ctype_digit($sql[$k]) || $sql[$k] === '_')) {
                $sawExp = true;
                $pos = $k;
                while (
                    $pos < $len
                    && (\ctype_digit($sql[$pos]) || $sql[$pos] === '_')
                ) {
                    $pos++;
                }
            } else {
                $text = \substr($sql, $start, $k - $start);
                throw new ParseError(
                    \sprintf('unrecognized token: %s', $text),
                    $start,
                    $text,
                );
            }
        }

        if ($pos < $len && Token::isIdentChar($sql[$pos])) {
            $pos = Token::scanEnd($sql, $pos);
            $text = \substr($sql, $start, $pos - $start);
            throw new ParseError(
                \sprintf('unrecognized token: %s', $text),
                $start,
                $text,
            );
        }

        $text = \substr($sql, $start, $pos - $start);

        if (\str_contains($text, '_')) {
            if (\preg_match('/^_|_$|__|_[._eE+\-]|[._eE+\-]_/', $text) === 1) {
                throw new ParseError('malformed number', $start, $text);
            }

            $text = \str_replace('_', '', $text);
        }

        if ($sawHex) {
            return new Token(
                TokenKind::Integer,
                (string) \hexdec($text),
                $start,
                $pos,
            );
        }

        if (!$sawDot && !$sawExp) {
            return new Token(TokenKind::Integer, $text, $start, $pos);
        }

        return new Token(TokenKind::Real, $text, $start, $pos);
    }

    private function scanVariable(string $sql, int $len, int $start): Token
    {
        if ($sql[$start] === '?') {
            $pos = $start + 1;
            while ($pos < $len && \ctype_digit($sql[$pos])) {
                $pos++;
            }

            $text = \substr($sql, $start, $pos - $start);

            return new Token(TokenKind::Variable, $text, $start, $pos);
        }

        $pos = $start + 1;
        if ($pos >= $len || !Token::isIdentChar($sql[$pos])) {
            throw new ParseError(
                \sprintf('unrecognized token: %s', $sql[$start]),
                $start,
                $sql[$start],
            );
        }

        while ($pos < $len) {
            if (Token::isIdentChar($sql[$pos])) {
                $pos++;

                continue;
            }

            if (
                $sql[$pos] === ':'
                && ($pos + 1) < $len
                && $sql[$pos + 1] === ':'
                && ($pos + 2) < $len
                && Token::isIdentChar($sql[$pos + 2])
            ) {
                $pos += 2;

                continue;
            }

            break;
        }

        if ($pos < $len && $sql[$pos] === '(') {
            $close = \strpos($sql, ')', $pos);
            if ($close !== false && $close > ($pos + 1)) {
                $content = \substr($sql, $pos + 1, $close - $pos - 1);
                if (\strpbrk($content, " \t\n\v\f\r") === false) {
                    $pos = $close + 1;
                }
            }
        }

        $text = \substr($sql, $start, $pos - $start);

        return new Token(TokenKind::Variable, $text, $start, $pos);
    }

    private function scanQuoted(string $sql, int $len, int $start): Token
    {
        $q = $sql[$start];
        $pos = $start + 1;

        while ($pos < $len) {
            if ($sql[$pos] === $q) {
                if (($pos + 1) < $len && $sql[$pos + 1] === $q) {
                    $pos += 2;

                    continue;
                }

                $text = \substr($sql, $start, $pos + 1 - $start);

                return match ($q) {
                    "'" => new Token(
                        TokenKind::StringLiteral,
                        $text,
                        $start,
                        $pos + 1,
                    ),
                    '"' => new Token(
                        TokenKind::DoubleQuoted,
                        $text,
                        $start,
                        $pos + 1,
                    ),
                    '`' => new Token(
                        TokenKind::Backquoted,
                        $text,
                        $start,
                        $pos + 1,
                    ),
                    default => throw new ParseError(
                        \sprintf('unrecognized quote: %s', $q),
                        $start,
                        $q,
                    ),
                };
            }

            $pos++;
        }

        throw new ParseError(
            \sprintf('unterminated string starting at offset %d', $start),
            $start,
            $q,
        );
    }

    private function scanBracket(string $sql, int $_len, int $start): Token
    {
        $close = \strpos($sql, ']', $start + 1);
        if ($close === false) {
            throw new ParseError(
                'unterminated bracket identifier',
                $start,
                '[',
            );
        }

        return new Token(
            TokenKind::Bracket,
            \substr($sql, $start, $close + 1 - $start),
            $start,
            $close + 1,
        );
    }

    private function scanBlob(string $sql, int $len, int $start): Token
    {
        $pos = $start + 2;
        $bodyStart = $pos;
        while ($pos < $len && \ctype_xdigit($sql[$pos])) {
            $pos++;
        }

        if ($pos >= $len || $sql[$pos] !== "'") {
            throw new ParseError(
                'unterminated blob literal',
                $start,
                \substr($sql, $start, 2),
            );
        }

        if ((($pos - $bodyStart) % 2) !== 0) {
            throw new ParseError(
                \sprintf('blob literal with odd hex length: %s', \substr(
                    $sql,
                    $start,
                    $pos + 1 - $start,
                )),
                $start,
                \substr($sql, $start, $pos + 1 - $start),
            );
        }

        return new Token(
            TokenKind::Blob,
            \substr($sql, $start, $pos + 1 - $start),
            $start,
            $pos + 1,
        );
    }

    private function scanOperator(string $sql, int $len, int $start): ?Token
    {
        $next = ($start + 1) < $len ? $sql[$start + 1] : '';

        return match ($sql[$start]) {
            '(' => new Token(TokenKind::LeftParen, '(', $start, $start + 1),
            ')' => new Token(TokenKind::RightParen, ')', $start, $start + 1),
            ',' => new Token(TokenKind::Comma, ',', $start, $start + 1),
            '.' => new Token(TokenKind::Dot, '.', $start, $start + 1),
            ';' => new Token(TokenKind::Semicolon, ';', $start, $start + 1),
            '*' => new Token(TokenKind::Star, '*', $start, $start + 1),
            '+' => new Token(TokenKind::Plus, '+', $start, $start + 1),
            '/' => new Token(TokenKind::Slash, '/', $start, $start + 1),
            '%' => new Token(TokenKind::Percent, '%', $start, $start + 1),
            '&' => new Token(TokenKind::BitAnd, '&', $start, $start + 1),
            '~' => new Token(TokenKind::BitNot, '~', $start, $start + 1),
            '|' => $next === '|'
                ? new Token(TokenKind::Concat, '||', $start, $start + 2)
                : new Token(TokenKind::BitOr, '|', $start, $start + 1),
            '=' => $next === '='
                ? new Token(TokenKind::Equal, '==', $start, $start + 2)
                : new Token(TokenKind::Equal, '=', $start, $start + 1),
            '!' => $next === '='
                ? new Token(TokenKind::NotEqual, '!=', $start, $start + 2)
                : throw new ParseError('unrecognized token: !', $start, '!'),
            '<' => match ($next) {
                '<' => new Token(
                    TokenKind::LeftShift,
                    '<<',
                    $start,
                    $start + 2,
                ),
                '=' => new Token(
                    TokenKind::LessEqual,
                    '<=',
                    $start,
                    $start + 2,
                ),
                '>' => new Token(TokenKind::NotEqual, '<>', $start, $start + 2),
                default => new Token(
                    TokenKind::LessThan,
                    '<',
                    $start,
                    $start + 1,
                ),
            },
            '>' => match ($next) {
                '>' => new Token(
                    TokenKind::RightShift,
                    '>>',
                    $start,
                    $start + 2,
                ),
                '=' => new Token(
                    TokenKind::GreaterEqual,
                    '>=',
                    $start,
                    $start + 2,
                ),
                default => new Token(
                    TokenKind::GreaterThan,
                    '>',
                    $start,
                    $start + 1,
                ),
            },
            '-' => $this->scanMinus($sql, $len, $start, $next),
            default => null,
        };
    }

    private function scanMinus(
        string $sql,
        int $len,
        int $start,
        string $next,
    ): Token {
        if ($next !== '>') {
            return new Token(TokenKind::Minus, '-', $start, $start + 1);
        }

        return ($start + 2) < $len && $sql[$start + 2] === '>'
            ? new Token(TokenKind::Pointer, '->>', $start, $start + 3)
            : new Token(TokenKind::Pointer, '->', $start, $start + 2);
    }

    private function skipLineComment(string $sql, int $len, int $pos): int
    {
        $pos += 2;
        while ($pos < $len && $sql[$pos] !== "\n") {
            $pos++;
        }

        return $pos;
    }

    private function skipBlockComment(string $sql, int $len, int $pos): int
    {
        $pos += 2;
        while (($pos + 1) < $len && \substr($sql, $pos, 2) !== '*/') {
            $pos++;
        }

        return ($pos + 1) < $len ? $pos + 2 : $len;
    }
}
