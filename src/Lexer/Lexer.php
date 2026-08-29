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

    private const string IDENTIFIER_BYTES =
        '_'
            . 'abcdefghijklmnopqrstuvwxyz'
            . 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'
            . '0123456789';

    private const string DIGIT_BYTES = '0123456789_';
    private const string HEX_DIGITS = '0123456789abcdefABCDEF';
    private const string HEX_BYTES = self::HEX_DIGITS . '_';

    private const int SCAN_OPERATOR = 0;
    private const int SCAN_WORD = 1;
    private const int SCAN_SIMPLE = 2;
    private const int SCAN_BLOB_OR_WORD = 3;
    private const int SCAN_DIGIT = 4;
    private const int SCAN_QUOTE = 5;
    private const int SCAN_VARIABLE = 6;
    private const int SCAN_BRACKET = 7;
    private const int SCAN_DOT = 8;
    private const int SCAN_MINUS = 9;
    private const int SCAN_SLASH = 10;
    private const int SCAN_SPACE = 11;
    private const string WHITESPACE_BYTES = " \t\n\v\f\r";

    /**
     * Bytes that are a whole token on their own, whatever follows them.
     *
     * @var array<string, TokenKind>
     */
    private const array SIMPLE = [
        '(' => TokenKind::LeftParen,
        ')' => TokenKind::RightParen,
        ',' => TokenKind::Comma,
        ';' => TokenKind::Semicolon,
        '*' => TokenKind::Star,
        '+' => TokenKind::Plus,
        '%' => TokenKind::Percent,
        '&' => TokenKind::BitAnd,
        '~' => TokenKind::BitNot,
    ];

    /**
     * Which scanner each of the 256 leading bytes dispatches to, so the
     * main loop is one table lookup and a jump rather than a chain of
     * character tests.
     *
     * @return array<string, int>
     */
    private static function scanners(): array
    {
        $scanners = \array_fill_keys(
            \array_map(\chr(...), \range(0, 255)),
            self::SCAN_OPERATOR,
        );

        foreach (\str_split(self::IDENTIFIER_BYTES) as $byte) {
            $scanners[$byte] = self::SCAN_WORD;
        }

        foreach (\range(0x80, 0xFF) as $byte) {
            $scanners[\chr($byte)] = self::SCAN_WORD;
        }

        foreach (\str_split('0123456789') as $byte) {
            $scanners[$byte] = self::SCAN_DIGIT;
        }

        foreach (\array_keys(self::SIMPLE) as $byte) {
            $scanners[$byte] = self::SCAN_SIMPLE;
        }

        $scanners['x'] = self::SCAN_BLOB_OR_WORD;
        $scanners['X'] = self::SCAN_BLOB_OR_WORD;

        foreach (\str_split('\'"`') as $byte) {
            $scanners[$byte] = self::SCAN_QUOTE;
        }

        foreach (\str_split('?:@$#') as $byte) {
            $scanners[$byte] = self::SCAN_VARIABLE;
        }

        foreach (\str_split(self::WHITESPACE_BYTES) as $byte) {
            $scanners[$byte] = self::SCAN_SPACE;
        }

        $scanners['['] = self::SCAN_BRACKET;
        $scanners['.'] = self::SCAN_DOT;
        $scanners['-'] = self::SCAN_MINUS;
        $scanners['/'] = self::SCAN_SLASH;

        return $scanners;
    }

    public function __construct(
        private string $sql,
    ) {}

    /** @return \Generator<int, list<Token>, mixed, mixed> */
    #[\Override]
    public function tokenChunks(): \Generator
    {
        /** @var array<string, int>|null $scanners */
        static $scanners = null;
        $scanners ??= self::scanners();

        $sql = $this->sql;
        $len = \strlen($sql);
        $pos = 0;
        /** @var Token|null $prev */
        $prev = null;
        /** @var list<Token> $tokens */
        $tokens = [];
        $count = 0;

        if (\strncmp($sql, "\xEF\xBB\xBF", 3) === 0) {
            $pos = 3;
        }

        while ($pos < $len) {
            $c = $sql[$pos];
            $scan = $scanners[$c];

            if ($scan === self::SCAN_SPACE) {
                $pos++;

                if ($pos >= $len) {
                    break;
                }

                $c = $sql[$pos];
                $scan = $scanners[$c];

                if ($scan === self::SCAN_SPACE) {
                    $pos += \strspn($sql, self::WHITESPACE_BYTES, $pos);

                    if ($pos >= $len) {
                        break;
                    }

                    $c = $sql[$pos];
                    $scan = $scanners[$c];
                }
            }

            switch ($scan) {
                case self::SCAN_WORD:
                    $token = $this->scanWord($sql, $len, $pos, $prev);

                    break;
                case self::SCAN_SIMPLE:
                    $token = new Token(self::SIMPLE[$c], $c, $pos, $pos + 1);

                    break;
                case self::SCAN_BLOB_OR_WORD:
                    $token =
                        ($pos + 1) < $len && $sql[$pos + 1] === "'"
                            ? $this->scanBlob($sql, $len, $pos)
                            : $this->scanWord($sql, $len, $pos, $prev);

                    break;
                case self::SCAN_DIGIT:
                    $token = $this->scanNumber($sql, $len, $pos);

                    break;
                case self::SCAN_QUOTE:
                    $token = $this->scanQuoted($sql, $len, $pos);

                    break;
                case self::SCAN_VARIABLE:
                    $token = $this->scanVariable($sql, $len, $pos);

                    break;
                case self::SCAN_BRACKET:
                    $token = $this->scanBracket($sql, $len, $pos);

                    break;
                case self::SCAN_DOT:
                    $token =
                        ($pos + 1) < $len
                        && $sql[$pos + 1] >= '0'
                        && $sql[$pos + 1] <= '9'
                            ? $this->scanNumber($sql, $len, $pos)
                            : new Token(TokenKind::Dot, '.', $pos, $pos + 1);

                    break;
                case self::SCAN_MINUS:
                    $next = ($pos + 1) < $len ? $sql[$pos + 1] : '';

                    if ($next === '-') {
                        $pos = $this->skipLineComment($sql, $len, $pos);

                        continue 2;
                    }

                    $token = $this->scanMinus($sql, $len, $pos, $next);

                    break;
                case self::SCAN_SLASH:
                    if (($pos + 1) < $len && $sql[$pos + 1] === '*') {
                        $pos = $this->skipBlockComment($sql, $len, $pos);

                        continue 2;
                    }

                    $token = new Token(TokenKind::Slash, '/', $pos, $pos + 1);

                    break;
                default:
                    $token = $this->scanOperator(
                        $sql,
                        $pos,
                        ($pos + 1) < $len ? $sql[$pos + 1] : '',
                    ) ?? throw new ParseError(
                            \sprintf('unrecognized token: %s', $c),
                            $pos,
                            $c,
                        );
            }

            $pos = $token->end;
            $prev = $token;
            $tokens[] = $token;

            if (++$count === self::CHUNK_SIZE) {
                yield $tokens;

                $tokens = [];
                $count = 0;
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
        $end = $pos + 1 + \strspn($sql, self::IDENTIFIER_BYTES, $pos + 1);

        if ($end < $len && $sql[$end] >= "\x80") {
            $end = Token::scanEnd($sql, $end);
        }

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
            $pos += \strspn($sql, self::HEX_BYTES, $pos);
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
            $pos += \strspn($sql, self::DIGIT_BYTES, $pos);

            if ($pos < $len && $sql[$pos] === '.') {
                $sawDot = true;
                $pos++;
                $pos += \strspn($sql, self::DIGIT_BYTES, $pos);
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
                $pos = $k + \strspn($sql, self::DIGIT_BYTES, $k);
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
        $end = $this->closingQuote($sql, $len, $start, $q);

        $kind = match ($q) {
            "'" => TokenKind::StringLiteral,
            '"' => TokenKind::DoubleQuoted,
            default => TokenKind::Backquoted,
        };

        return new Token(
            $kind,
            \substr($sql, $start, $end - $start),
            $start,
            $end,
        );
    }

    private function closingQuote(
        string $sql,
        int $len,
        int $start,
        string $q,
    ): int {
        $pos = $start + 1;

        while (($pos = \strpos($sql, $q, $pos)) !== false) {
            if (($pos + 1) < $len && $sql[$pos + 1] === $q) {
                $pos += 2;

                continue;
            }

            return $pos + 1;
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
        $bodyStart = $start + 2;
        $pos = $bodyStart + \strspn($sql, self::HEX_DIGITS, $bodyStart);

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

    /**
     * The operators the scanner table cannot settle on the leading byte
     * alone. Everything shorter than this is a {@see self::SIMPLE} byte
     * or has its own scanner.
     */
    private function scanOperator(string $sql, int $start, string $next): ?Token
    {
        return match ($sql[$start]) {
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
        $end = \strpos($sql, "\n", $pos + 2);

        return $end === false ? $len : $end;
    }

    private function skipBlockComment(string $sql, int $len, int $pos): int
    {
        $end = \strpos($sql, '*/', $pos + 2);

        return $end === false ? $len : $end + 2;
    }
}
