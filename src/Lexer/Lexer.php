<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\ParseError;

final readonly class Lexer implements LexerInterface
{
    /**
     * Every word the scanner recognises: the keywords, plus the two
     * boolean literals, which SQLite does not count as keywords but
     * which do lex to a kind of their own. One table so that a word
     * costs one lookup — asking a match first and the keyword table
     * after hashed the same string twice.
     *
     * The keys are the kinds' own values, so a spelling is written in
     * exactly one place; a constant expression is folded at compile
     * time, so naming them here costs nothing at run time.
     *
     * @var array<string, TokenKind>
     */
    private const array WORDS = Token::KEYWORDS
        + [
            TokenKind::True->value => TokenKind::True,
            TokenKind::False->value => TokenKind::False,
        ];

    /**
     * Tokens handed over per yield. Measured over 10,000 statements:
     * 1024 is worth 11% against yielding one at a time, more than the
     * whole token list is worth, at 146 KB of live tokens rather than
     * 62 MB of them.
     */
    private const int CHUNK_SIZE = 1024;

    public function __construct(
        private string $sql,
    ) {}

    /**
     * Yields the tokens of the input lazily, a chunk at a time.
     *
     * The parser still sees one token at a time and never looks past
     * it; the chunk only decides how often the generator suspends.
     * Yielding per token suspended and resumed once per token, which
     * measured about a tenth of a whole parse. Handing over 1024 at
     * a time pays that a thousandth as often and holds 1024 tokens,
     * where materializing the whole list would hold every one of them
     * and, past a few thousand statements, win less for it.
     *
     * @return \Generator<int, list<Token>, mixed, mixed>
     */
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
            // Whole runs at a time, and unconditionally: whitespace is
            // most of the bytes in a formatted script, and one strspn
            // measures cheaper here than the comparisons a guard would
            // put on the path of every other token. Carry on into the
            // token rather than returning to the top of the loop, which
            // would ask a second time at the token's own first byte,
            // where the answer is always zero.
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

            // Everything below here produces exactly one token, so the
            // branches only say which one and the tail is written once.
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

    /**
     * Yields the tokens of the input lazily, one at a time. The
     * parser reads chunks; this is for callers that want a plain
     * token stream and are not counting generator resumes.
     *
     * @return \Generator<int, Token, mixed, mixed>
     */
    #[\Override]
    public function tokens(): \Generator
    {
        // Not "yield from": that would hand on each chunk's own keys,
        // so every chunk would repeat 0..1023 and a caller collecting
        // the stream by key would keep only the last chunk's worth.
        foreach ($this->tokenChunks() as $chunk) {
            foreach ($chunk as $token) {
                yield $token;
            }
        }
    }

    /**
     * The word at $pos: a keyword, one of the three that are keywords
     * only in one position, or an identifier.
     */
    private function scanWord(
        string $sql,
        int $len,
        int $pos,
        ?Token $prev,
    ): Token {
        $end = Token::scanEnd($sql, $pos + 1);
        $text = \substr($sql, $pos, $end - $pos);
        $kind = self::WORDS[\strtolower($text)] ?? TokenKind::Identifier;

        // A few words are keywords only in one position; anywhere else
        // they are ordinary names.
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

    /**
     * The kind of WINDOW, OVER or FILTER here: the keyword where its
     * context allows it, an ordinary identifier everywhere else.
     */
    private function isContextKeyword(
        TokenKind $kind,
        ?Token $prev,
        string $sql,
        int $len,
        int $pos,
    ): bool {
        // FILTER and OVER follow a call's closing parenthesis.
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

        // WINDOW names a definition: "WINDOW <name> AS".
        $name = $this->peek($sql, $len, $pos);

        if ($name->kind !== TokenKind::Identifier) {
            return false;
        }

        return $this->peek($sql, $len, $name->end)->kind === TokenKind::As;
    }

    /** Looks at the next token without consuming it. */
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

            // A dot after digits always belongs to the number, whatever
            // follows it: "1." is a float, and "1.2.3" is two of them.
            // A dangling exponent after it is caught below.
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

    /**
     * The operator or punctuation at $start, or null when the byte
     * starts neither.
     *
     * One match over the first byte: every operator is then one jump
     * away rather than a walk down a chain of comparisons.
     */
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

    /** "->" and "->>" are one token; a lone "-" is the operator. */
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
