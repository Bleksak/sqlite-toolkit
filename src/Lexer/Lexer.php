<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer;

use Bleksak\SqliteParser\Lexer\Token\AbstractToken;
use Bleksak\SqliteParser\Lexer\Token\BackquotedToken;
use Bleksak\SqliteParser\Lexer\Token\BitAndToken;
use Bleksak\SqliteParser\Lexer\Token\BitNotToken;
use Bleksak\SqliteParser\Lexer\Token\BitOrToken;
use Bleksak\SqliteParser\Lexer\Token\BlobToken;
use Bleksak\SqliteParser\Lexer\Token\BracketToken;
use Bleksak\SqliteParser\Lexer\Token\CommaToken;
use Bleksak\SqliteParser\Lexer\Token\ConcatToken;
use Bleksak\SqliteParser\Lexer\Token\DblquotedToken;
use Bleksak\SqliteParser\Lexer\Token\DotToken;
use Bleksak\SqliteParser\Lexer\Token\EqToken;
use Bleksak\SqliteParser\Lexer\Token\GeToken;
use Bleksak\SqliteParser\Lexer\Token\GtToken;
use Bleksak\SqliteParser\Lexer\Token\IdToken;
use Bleksak\SqliteParser\Lexer\Token\IntegerToken;
use Bleksak\SqliteParser\Lexer\Token\LeToken;
use Bleksak\SqliteParser\Lexer\Token\LpToken;
use Bleksak\SqliteParser\Lexer\Token\LShiftToken;
use Bleksak\SqliteParser\Lexer\Token\LtToken;
use Bleksak\SqliteParser\Lexer\Token\MinusToken;
use Bleksak\SqliteParser\Lexer\Token\NeToken;
use Bleksak\SqliteParser\Lexer\Token\PercentToken;
use Bleksak\SqliteParser\Lexer\Token\PlusToken;
use Bleksak\SqliteParser\Lexer\Token\PtrToken;
use Bleksak\SqliteParser\Lexer\Token\QnumberToken;
use Bleksak\SqliteParser\Lexer\Token\RealToken;
use Bleksak\SqliteParser\Lexer\Token\RpToken;
use Bleksak\SqliteParser\Lexer\Token\RShiftToken;
use Bleksak\SqliteParser\Lexer\Token\SelectToken;
use Bleksak\SqliteParser\Lexer\Token\SemicolonToken;
use Bleksak\SqliteParser\Lexer\Token\SlashToken;
use Bleksak\SqliteParser\Lexer\Token\StarToken;
use Bleksak\SqliteParser\Lexer\Token\StringToken;
use Bleksak\SqliteParser\Lexer\Token\TokenInterface;
use Bleksak\SqliteParser\Lexer\Token\VariableToken;
use Bleksak\SqliteParser\ParseError;

final class Lexer implements LexerInterface
{
    /** @var array<string, class-string<AbstractToken>> */
    private const KEYWORDS = [
        'select' => SelectToken::class,
    ];

    public function __construct(
        private readonly string $sql,
    ) {}

    /** @return iterable<TokenInterface> */
    #[\Override]
    public function tokens(): iterable
    {
        $sql = $this->sql;
        $len = \strlen($sql);
        $pos = 0;

        while ($pos < $len) {
            $c = $sql[$pos];

            if ($pos === 0 && \strncmp($sql, "\xEF\xBB\xBF", 3) === 0) {
                $pos = 3;

                continue;
            }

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

            if (
                ($c === 'X' || $c === 'x')
                && ($pos + 1) < $len
                && $sql[$pos + 1] === "'"
            ) {
                $token = $this->scanBlob($sql, $len, $pos);
                $pos = $token->end;

                yield $token;

                continue;
            }

            if (
                $c === '_'
                || $c >= 'a' && $c <= 'z'
                || $c >= 'A' && $c <= 'Z'
                || \ord($c) >= 0x80
            ) {
                $start = $pos;
                $pos = $this->scanIdent($sql, $len, $pos + 1);
                $text = \substr($sql, $start, $pos - $start);
                $class = self::KEYWORDS[\strtolower($text)] ?? IdToken::class;

                yield new $class($text, $start, $pos);

                continue;
            }

            if (
                $c >= '0' && $c <= '9'
                || $c === '.'
                && ($pos + 1) < $len
                && $this->isDigit($sql[$pos + 1])
            ) {
                $token = $this->scanNumber($sql, $len, $pos);
                $pos = $token->end;

                yield $token;

                continue;
            }

            if (
                $c === '?'
                || $c === ':'
                || $c === '@'
                || $c === '$'
                || $c === '#'
            ) {
                $token = $this->scanVariable($sql, $len, $pos);
                $pos = $token->end;

                yield $token;

                continue;
            }

            if ($c === "'" || $c === '"' || $c === '`') {
                $token = $this->scanQuoted($sql, $len, $pos);
                $pos = $token->end;

                yield $token;

                continue;
            }

            if ($c === '[') {
                $token = $this->scanBracket($sql, $len, $pos);
                $pos = $token->end;

                yield $token;

                continue;
            }

            $token = $this->scanOperator($sql, $len, $pos);
            if ($token !== null) {
                $pos = $token->end;

                yield $token;

                continue;
            }

            throw new ParseError(
                \sprintf('unrecognized token: %s', $c),
                $pos,
                $c,
            );
        }
    }

    private function scanNumber(
        string $sql,
        int $len,
        int $start,
    ): TokenInterface {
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
                && ($this->isXdigit($sql[$pos]) || $sql[$pos] === '_')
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
        } elseif ($sql[$pos] === '.') {
            $sawDot = true;
            $pos++;
            while (
                $pos < $len
                && ($this->isDigit($sql[$pos]) || $sql[$pos] === '_')
            ) {
                $pos++;
            }
        } else {
            while (
                $pos < $len
                && ($this->isDigit($sql[$pos]) || $sql[$pos] === '_')
            ) {
                $pos++;
            }

            if ($pos < $len && $sql[$pos] === '.') {
                $next = ($pos + 1) < $len ? $sql[$pos + 1] : '';
                $digit = $this->isDigit($next);
                $exp = $next === 'e' || $next === 'E';
                if (
                    $digit
                    || $next === '_'
                    || $next === ''
                    || $exp && $this->expHasDigit($sql, $len, $pos + 1)
                ) {
                    $sawDot = true;
                    $pos++;
                    while (
                        $pos < $len
                        && ($this->isDigit($sql[$pos]) || $sql[$pos] === '_')
                    ) {
                        $pos++;
                    }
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
            if ($k < $len && ($this->isDigit($sql[$k]) || $sql[$k] === '_')) {
                $sawExp = true;
                $pos = $k;
                while (
                    $pos < $len
                    && ($this->isDigit($sql[$pos]) || $sql[$pos] === '_')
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

        if ($pos < $len && $this->isIdentChar($sql[$pos])) {
            $pos = $this->scanIdent($sql, $len, $pos);
            $text = \substr($sql, $start, $pos - $start);
            throw new ParseError(
                \sprintf('unrecognized token: %s', $text),
                $start,
                $text,
            );
        }

        $text = \substr($sql, $start, $pos - $start);
        if (\str_contains($text, '_')) {
            $class = QnumberToken::class;
        } elseif ($sawHex || !$sawDot && !$sawExp) {
            $class = IntegerToken::class;
        } else {
            $class = RealToken::class;
        }

        return new $class($text, $start, $pos);
    }

    private function scanVariable(
        string $sql,
        int $len,
        int $start,
    ): TokenInterface {
        if ($sql[$start] === '?') {
            $pos = $start + 1;
            while ($pos < $len && $this->isDigit($sql[$pos])) {
                $pos++;
            }

            return new VariableToken(
                \substr($sql, $start, $pos - $start),
                $start,
                $pos,
            );
        }

        $pos = $start + 1;
        if ($pos >= $len || !$this->isIdentChar($sql[$pos])) {
            throw new ParseError(
                \sprintf('unrecognized token: %s', $sql[$start]),
                $start,
                $sql[$start],
            );
        }

        while ($pos < $len) {
            if ($this->isIdentChar($sql[$pos])) {
                $pos++;

                continue;
            }

            if (
                $sql[$pos] === ':'
                && ($pos + 1) < $len
                && $sql[$pos + 1] === ':'
                && ($pos + 2) < $len
                && $this->isIdentChar($sql[$pos + 2])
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

        return new VariableToken(
            \substr($sql, $start, $pos - $start),
            $start,
            $pos,
        );
    }

    private function scanQuoted(
        string $sql,
        int $len,
        int $start,
    ): TokenInterface {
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
                    "'" => new StringToken($text, $start, $pos + 1),
                    '"' => new DblquotedToken($text, $start, $pos + 1),
                    '`' => new BackquotedToken($text, $start, $pos + 1),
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

    private function scanBracket(
        string $sql,
        int $_len,
        int $start,
    ): TokenInterface {
        $close = \strpos($sql, ']', $start + 1);
        if ($close === false) {
            throw new ParseError(
                'unterminated bracket identifier',
                $start,
                '[',
            );
        }

        return new BracketToken(
            \substr($sql, $start, $close + 1 - $start),
            $start,
            $close + 1,
        );
    }

    private function scanBlob(string $sql, int $len, int $start): TokenInterface
    {
        $pos = $start + 2;
        $bodyStart = $pos;
        while ($pos < $len && $this->isXdigit($sql[$pos])) {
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

        return new BlobToken(
            \substr($sql, $start, $pos + 1 - $start),
            $start,
            $pos + 1,
        );
    }

    private function scanOperator(
        string $sql,
        int $len,
        int $start,
    ): ?TokenInterface {
        $c = $sql[$start];
        $next = ($start + 1) < $len ? $sql[$start + 1] : '';

        if ($c === '-') {
            if (\substr($sql, $start, 3) === '->>') {
                return new PtrToken('->>', $start, $start + 3);
            }

            if (\substr($sql, $start, 2) === '->') {
                return new PtrToken('->', $start, $start + 2);
            }

            return new MinusToken('-', $start, $start + 1);
        }

        if ($c === '<') {
            return match ($next) {
                '<' => new LShiftToken('<<', $start, $start + 2),
                '=' => new LeToken('<=', $start, $start + 2),
                '>' => new NeToken('<>', $start, $start + 2),
                default => new LtToken('<', $start, $start + 1),
            };
        }

        if ($c === '>') {
            return match ($next) {
                '>' => new RShiftToken('>>', $start, $start + 2),
                '=' => new GeToken('>=', $start, $start + 2),
                default => new GtToken('>', $start, $start + 1),
            };
        }

        if ($c === '|') {
            return $next === '|'
                ? new ConcatToken('||', $start, $start + 2)
                : new BitOrToken('|', $start, $start + 1);
        }

        if ($c === '=') {
            return $next === '='
                ? new EqToken('==', $start, $start + 2)
                : new EqToken('=', $start, $start + 1);
        }

        if ($c === '!') {
            if ($next === '=') {
                return new NeToken('!=', $start, $start + 2);
            }

            throw new ParseError('unrecognized token: !', $start, '!');
        }

        return match ($c) {
            '(' => new LpToken('(', $start, $start + 1),
            ')' => new RpToken(')', $start, $start + 1),
            ',' => new CommaToken(',', $start, $start + 1),
            '.' => new DotToken('.', $start, $start + 1),
            ';' => new SemicolonToken(';', $start, $start + 1),
            '*' => new StarToken('*', $start, $start + 1),
            '+' => new PlusToken('+', $start, $start + 1),
            '/' => new SlashToken('/', $start, $start + 1),
            '%' => new PercentToken('%', $start, $start + 1),
            '&' => new BitAndToken('&', $start, $start + 1),
            '~' => new BitNotToken('~', $start, $start + 1),
            default => null,
        };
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

    private function expHasDigit(string $sql, int $len, int $k): bool
    {
        if ($k < $len && ($sql[$k] === '+' || $sql[$k] === '-')) {
            $k++;
        }

        return $k < $len && $this->isDigit($sql[$k]);
    }

    private function scanIdent(string $sql, int $len, int $pos): int
    {
        while ($pos < $len && $this->isIdentChar($sql[$pos])) {
            $pos++;
        }

        return $pos;
    }

    private function isDigit(string $c): bool
    {
        return $c >= '0' && $c <= '9';
    }

    private function isXdigit(string $c): bool
    {
        return (
            $this->isDigit($c)
            || $c >= 'a'
            && $c <= 'f'
            || $c >= 'A'
            && $c <= 'F'
        );
    }

    private function isIdentChar(string $c): bool
    {
        return (
            $c === '_'
            || $c >= 'a'
            && $c <= 'z'
            || $c >= 'A'
            && $c <= 'Z'
            || $this->isDigit($c)
            || \ord($c) >= 0x80
        );
    }
}
