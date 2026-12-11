<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Modifier extends Model
{
    use HasFactory;

    protected $fillable = [
        'modifier_group_id',
        'name',
        'price_adjustment',
        'is_merchant_price_active',
        'merchant_prices',
        'cogs_adjustment',
        'is_active',
    ];

    protected $casts = [
        'price_adjustment' => 'float',
        'is_merchant_price_active' => 'boolean',
        'merchant_prices' => 'array',
        'cogs_adjustment' => 'float',
        'is_active' => 'boolean',
    ];

    protected $appends = [
        'resolved_merchant_prices',
    ];

    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(RawMaterial::class, 'modifier_recipes')->withPivot('amount')->withTrashed();
    }

    public function scopeAvailableFor(Builder $query, Product $product): Builder
    {
        return $query->where('is_active', true)
            ->whereHas('group', fn (Builder $group) => $group->where('is_active', true)
                ->where(function (Builder $linked) use ($product): void {
                    $linked->whereHas('products', fn (Builder $products) => $products->where('products.id', $product->id))
                        ->orWhere('modifier_groups.product_id', $product->id);
                }));
    }

    public function group()
    {
        return $this->belongsTo(ModifierGroup::class, 'modifier_group_id');
    }

    public function priceForChannel(?string $channel = null): float
    {
        $channelKey = strtoupper(trim((string) $channel));
        if (! $this->is_merchant_price_active || ! in_array($channelKey, Order::MerchantChannels, true)) {
            return (float) $this->price_adjustment;
        }

        $prices = is_array($this->merchant_prices) ? $this->merchant_prices : [];
        $config = $prices[$channelKey] ?? null;
        if (! is_array($config) || ! isset($config['value']) || (float) $config['value'] <= 0) {
            return (float) $this->price_adjustment;
        }

        $value = (float) $config['value'];
        if (($config['type'] ?? 'nominal') === 'percent') {
            return (float) round((float) $this->price_adjustment * (1 + ($value / 100)));
        }

        return max(0.0, $value);
    }

    public function merchantFeeForChannel(?string $channel = null, ?float $unitPrice = null): float
    {
        $channelKey = strtoupper(trim((string) $channel));
        if (! $this->is_merchant_price_active || ! in_array($channelKey, Order::MerchantChannels, true)) {
            return 0.0;
        }

        $prices = is_array($this->merchant_prices) ? $this->merchant_prices : [];
        $config = $prices[$channelKey] ?? null;
        if (! is_array($config)) {
            return 0.0;
        }

        $feeValue = isset($config['fee_value']) ? (float) $config['fee_value'] : 0.0;
        if ($feeValue <= 0) {
            return 0.0;
        }

        $resolvedPrice = max(0.0, $unitPrice ?? $this->priceForChannel($channelKey));
        if (($config['fee_type'] ?? 'percent') === 'nominal') {
            return round(min($resolvedPrice, $feeValue), 2);
        }

        return round($resolvedPrice * ($feeValue / 100), 2);
    }

    /** @return array<string, float> */
    public function resolvedMerchantPrices(): array
    {
        $resolved = [];
        if (! $this->is_merchant_price_active) {
            return $resolved;
        }

        foreach (Order::MerchantChannels as $channel) {
            $prices = is_array($this->merchant_prices) ? $this->merchant_prices : [];
            $config = $prices[$channel] ?? null;
            if (is_array($config) && isset($config['value']) && (float) $config['value'] > 0) {
                $resolved[$channel] = $this->priceForChannel($channel);
            }
        }

        return $resolved;
    }

    /** @return array<string, float> */
    public function getResolvedMerchantPricesAttribute(): array
    {
        return $this->resolvedMerchantPrices();
    }

    /** @return array<string, array{type: string, value: float, fee_type?: string, fee_value?: float}>|null */
    public static function sanitizeMerchantPrices(mixed $raw): ?array
    {
        return Product::sanitizeMerchantPrices($raw);
    }
}
