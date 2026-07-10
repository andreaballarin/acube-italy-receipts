<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Singola voce di errore di validazione, in stile FastAPI (ValidationError della spec). */
final class ValidationError extends Model
{
    /**
     * @param array<int, string|int> $loc percorso del campo non valido (es. ["body", "items", 0, "quantity"])
     * @param string $msg messaggio di errore leggibile
     * @param string $type identificatore del tipo di errore (es. "value_error")
     * @param mixed $input valore grezzo che ha causato l'errore
     * @param ?array<string, mixed> $ctx contesto aggiuntivo sull'errore
     */
    public function __construct(
        public array $loc,
        public string $msg,
        public string $type,
        public mixed $input = null,
        public ?array $ctx = null,
    ) {}

    /**
     * @param array<string, mixed> $data
     *
     * @return self
     */
    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            loc: (array) $data['loc'],
            msg: (string) $data['msg'],
            type: (string) $data['type'],
            input: $data['input'] ?? null,
            ctx: isset($data['ctx']) ? (array) $data['ctx'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'loc' => $this->loc,
            'msg' => $this->msg,
            'type' => $this->type,
            'input' => $this->input,
            'ctx' => $this->ctx,
        ];
    }
}
