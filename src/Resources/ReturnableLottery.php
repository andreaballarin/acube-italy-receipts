<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Codici lotteria associati a uno scontrino rendibile (ReturnableLottery della spec). */
final class ReturnableLottery extends Model
{
    /**
     * @param ?string $lotteryCode codice lotteria
     * @param ?string $twoDimensionalLotteryCode codice lotteria bidimensionale
     */
    public function __construct(
        public ?string $lotteryCode = null,
        public ?string $twoDimensionalLotteryCode = null,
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
            lotteryCode: isset($data['lottery_code']) ? (string) $data['lottery_code'] : null,
            twoDimensionalLotteryCode: isset($data['two_dimensional_lottery_code'])
                ? (string) $data['two_dimensional_lottery_code']
                : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'lottery_code' => $this->lotteryCode,
            'two_dimensional_lottery_code' => $this->twoDimensionalLotteryCode,
        ];
    }
}
