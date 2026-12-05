<?php

namespace App\Services;

use App\Models\Tax;

class ProductPricingTaxService
{
    /**
     * Resolve and normalize independent Product Tax config ('percent' or 'flat') without altering rate by raw cost.
     *
     * @return array{tax_id: ?int, tax_type: string, tax_rate: float, tax: float}
     */
    public function normalizeProductTaxInput(
        ?string $taxType,
        ?float $taxRateInput,
        ?float $directTaxAmount = null
    ): array {
        $type = strtolower(trim((string) ($taxType ?? '')));
        if (!in_array($type, ['flat', 'percent'], true)) {
            $type = 'flat';
        }

        $value = $taxRateInput !== null
            ? max(0.0, $taxRateInput)
            : max(0.0, (float) ($directTaxAmount ?? 0.0));

        if ($type === 'percent' && $value > 100.0) {
            throw new \InvalidArgumentException('Tax percentage cannot be greater than 100.');
        }

        $rounded = round($value, 2);

        return [
            'tax_id' => null,
            'tax_type' => $type,
            'tax_rate' => $rounded,
            'tax' => $rounded,
        ];
    }

    /**
     * Resolve and normalize costing Tax config for Procurement lines (Flat or Percent of Raw Material Cost).
     *
     * @return array{tax_id: ?int, tax_type: string, tax_rate: float, tax: float}
     */
    public function normalizeTaxInput(
        float $rawMaterialCost,
        ?string $taxType,
        ?float $taxRateInput,
        ?float $directTaxAmount = null,
        ?int $taxId = null
    ): array {
        $rawMaterialCost = max(0.0, $rawMaterialCost);
        $resolvedTaxId = $taxId ? (int) $taxId : null;
        $type = strtolower(trim((string) ($taxType ?? '')));
        $rate = max(0.0, (float) ($taxRateInput ?? $directTaxAmount ?? 0.0));

        if ($resolvedTaxId) {
            $taxRule = Tax::find($resolvedTaxId);
            if ($taxRule) {
                $type = $taxRule->type === 'percent' ? 'percent' : 'flat';
                $rate = max(0.0, (float) $taxRule->value);
            } else {
                $resolvedTaxId = null;
            }
        }

        if (!in_array($type, ['flat', 'percent'], true)) {
            $type = 'flat';
        }

        if ($type === 'percent') {
            if ($rate > 100.0) {
                throw new \InvalidArgumentException('Tax percentage cannot be greater than 100.');
            }
            $taxAmount = round(($rawMaterialCost * $rate) / 100.0, 2);
        } else {
            // Preserve direct tax amount when flat mode is used without explicit tax_rate
            $rate = $taxRateInput !== null ? max(0.0, $taxRateInput) : max(0.0, (float) ($directTaxAmount ?? 0.0));
            $taxAmount = round($rate, 2);
        }

        return [
            'tax_id' => $resolvedTaxId,
            'tax_type' => $type,
            'tax_rate' => round($rate, 2),
            'tax' => $taxAmount,
        ];
    }

    /**
     * Normalize product VAT config, preserving explicit Without VAT ('exempt') override.
     *
     * @return array{type: ?string, value: ?float}
     */
    public function normalizeVatInput(?string $vatType, float $vatValue = 0.0): array
    {
        $type = strtolower(trim((string) ($vatType ?? '')));
        $value = max(0.0, $vatValue);

        if ($type === 'exempt') {
            return [
                'type' => 'exempt',
                'value' => 0.00,
            ];
        }

        if (!in_array($type, ['flat', 'percent'], true) || $value <= 0.0) {
            return [
                'type' => null,
                'value' => null,
            ];
        }

        if ($type === 'percent' && $value > 100.0) {
            throw new \InvalidArgumentException('Product VAT percent cannot be greater than 100.');
        }

        return [
            'type' => $type,
            'value' => round($value, 2),
        ];
    }

    /**
     * Normalize product discount input.
     *
     * @return array{type: ?string, value: float}
     */
    public function normalizeDiscountInput(?string $discountType, float $discountValue = 0.0): array
    {
        $type = strtolower(trim((string) ($discountType ?? '')));
        $value = max(0.0, $discountValue);

        if ($type === '' && $value > 0.0) {
            $type = 'percent';
        }

        if (!in_array($type, ['flat', 'percent'], true) || $value <= 0.0) {
            return [
                'type' => null,
                'value' => 0.00,
            ];
        }

        if ($type === 'percent' && $value > 100.0) {
            throw new \InvalidArgumentException('Product discount percent cannot be greater than 100.');
        }

        return [
            'type' => $type,
            'value' => round($value, 2),
        ];
    }
}

