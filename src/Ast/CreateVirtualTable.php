<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

final readonly class CreateVirtualTable extends AbstractAstNode implements
    StatementInterface
{
    /** @param list<Token> $args opaque argument tokens, as written */
    public function __construct(
        public ?Name $db,
        public Name $name,
        public bool $temp,
        public bool $ifNotExists,
        public Name $module,
        public array $args,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    /**
     * @param list<Token> $args
     */
    public static function create(
        string|Name $name,
        string|Name $module,
        string|Name|null $db = null,
        bool $temp = false,
        bool $ifNotExists = false,
        array $args = [],
    ): self {
        return new self(
            name: Coerce::name($name),
            module: Coerce::name($module),
            db: Coerce::nameOrNull($db),
            temp: $temp,
            ifNotExists: $ifNotExists,
            args: $args,
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        // The args are opaque tokens, commas included.
        $args = '';
        foreach ($this->args as $token) {
            $args .= $token->kind === TokenKind::Comma
                ? ','
                : ($args === '' ? '' : ' ') . $token->text;
        }
        $module =
            $this->module->toQuery($indent)
            . ($args === '' ? '' : '(' . $args . ')');

        return \implode("\n", [
            \implode(' ', \array_filter([
                'CREATE',
                $this->temp ? 'TEMP' : '',
                'VIRTUAL TABLE',
                $this->ifNotExists ? 'IF NOT EXISTS' : '',
            ])),
            $this->indented(
                ($this->db === null ? '' : $this->db->toQuery($indent) . '.')
                    . $this->name->toQuery($indent),
                $indent,
            ),
            'USING' . "\n" . $this->indented($module, $indent),
        ]);
    }
}
