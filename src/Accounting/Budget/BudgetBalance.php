<?php

declare(strict_types=1);

namespace Sujip\Xero\Accounting\Budget;

use Sujip\Xero\Support\Field;
use Sujip\Xero\Support\Model;

final class BudgetBalance extends Model
{
    private ?string $period = null;
    private ?float $amount = null;

    public function getPeriod(): ?string
    {
        return $this->period;
    }

    public function setPeriod(?string $period): self
    {
        $this->period = $period;

        return $this;
    }

    public function getAmount(): ?float
    {
        return $this->amount;
    }

    public function setAmount(?float $amount): self
    {
        $this->amount = $amount;

        return $this;
    }

    /**
     * @return array<string, Field>
     */
    protected static function getDefinitions(): array
    {
        return [
            'Period' => Field::string()->using('setPeriod'),
            'Amount' => Field::number()->using('setAmount'),
        ];
    }
}
