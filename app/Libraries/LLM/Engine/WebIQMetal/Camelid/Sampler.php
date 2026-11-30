<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

final class Sampler
{
    public function __construct(
        private readonly float $temperature = 0.8,
        private readonly float $topP = 0.9,
        int $seed = 42,
    ) {
        mt_srand($seed);
    }

    /** @param list<float> $logits */
    public function sample(array $logits): int
    {
        if ($this->temperature <= 0.0) {
            return $this->argmax($logits);
        }

        $maximum = -INF;
        foreach ($logits as $logit) {
            $maximum = max($maximum, $logit / $this->temperature);
        }

        $probabilities = [];
        $sum = 0.0;
        foreach ($logits as $index => $logit) {
            $probability = exp($logit / $this->temperature - $maximum);
            $probabilities[$index] = $probability;
            $sum += $probability;
        }
        foreach ($probabilities as $index => $probability) {
            $probabilities[$index] = $probability / $sum;
        }

        if ($this->topP > 0.0 && $this->topP < 1.0) {
            $cutoff = (1.0 - $this->topP) / max(1, count($probabilities) - 1);
            $probabilities = array_filter(
                $probabilities,
                static fn (float $probability): bool => $probability >= $cutoff,
            );
            arsort($probabilities, SORT_NUMERIC);

            $cumulative = 0.0;
            foreach ($probabilities as $index => $probability) {
                $cumulative += $probability;
                if ($cumulative > $this->topP) {
                    break;
                }
            }

            $target = $this->randomFloat() * $cumulative;
        } else {
            $target = $this->randomFloat();
        }

        $cumulative = 0.0;
        $last = array_key_last($probabilities) ?? 0;
        foreach ($probabilities as $index => $probability) {
            $cumulative += $probability;
            $last = $index;
            if ($target < $cumulative) {
                return $index;
            }
        }

        return $last;
    }

    /** @param list<float> $values */
    private function argmax(array $values): int
    {
        $maximumIndex = 0;
        $maximum = $values[0];
        foreach ($values as $index => $value) {
            if ($value > $maximum) {
                $maximum = $value;
                $maximumIndex = $index;
            }
        }

        return $maximumIndex;
    }

    private function randomFloat(): float
    {
        return mt_rand() / (mt_getrandmax() + 1);
    }
}

