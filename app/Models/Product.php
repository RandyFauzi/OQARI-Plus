<?php

namespace App\Models;

use App\Services\MediaService;
use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    use BelongsToShop, HasFactory, SoftDeletes;

    protected $fillable = [
        'shop_id',
        'category_id',
        'category_name',
        'name',
        'description',
        'price',
        'discount_price',
        'is_discount_active',
        'is_merchant_price_active',
        'merchant_prices',
        'image_path',
        'is_sold_out',
        'is_best_seller',
        'cogs',
        'hpp_overhead_cost',
        'hpp_target_margin', 'hpp_settings',
    ];

    protected $casts = [
        'price' => 'float',
        'discount_price' => 'float',
        'is_discount_active' => 'boolean',
        'is_merchant_price_active' => 'boolean',
        'merchant_prices' => 'array',
        'hpp_settings' => 'array',
        'is_best_seller' => 'boolean',
        'is_sold_out' => 'boolean',
    ];

    protected $appends = [
        'image_url',
        'effective_price',
        'discount_percentage',
        'has_active_discount',
    ];

    protected static function boot()
    {
        parent::boot();

        static::forceDeleted(function ($product) {
            if ($product->image_path && ! Str::startsWith($product->image_path, ['http://', 'https://', '/'])) {
                Storage::disk('public')->delete($product->image_path);
            }
        });
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function modifierGroups()
    {
        return $this->belongsToMany(ModifierGroup::class, 'product_modifier_group')
            ->withPivot('sort_order')
            ->withTimestamps();
    }

    public function recipes()
    {
        return $this->hasMany(ProductRecipe::class);
    }

    public function calculateHppFromRecipes(): float
    {
        $this->loadMissing('recipes.rawMaterial');
        $settings = $this->hpp_settings ?? [];
        $quantity = (float) ($settings['production_quantity'] ?? 1);
        $total = 0;
        foreach ($this->recipes as $recipe) {
            $unitCost = (float) ($recipe->rawMaterial->cost_per_unit ?? 0);
            $batchAmount = (float) ($recipe->batch_amount ?? ((float) $recipe->amount * $quantity));
            $total += round($unitCost * $batchAmount, 2);
        }
        $labor = (float) ($settings['labor_cost'] ?? 0);
        $overhead = ($settings['overhead_mode'] ?? 'fixed') === 'percentage'
            ? round(($total + $labor) * (float) ($settings['overhead_percent'] ?? 0) / 100, 2)
            : (float) ($settings['overhead_cost'] ?? $this->hpp_overhead_cost ?? 0);

        return round(($total + $labor + $overhead) / $quantity, 2);
    }

    public function getImageUrlAttribute()
    {
        return app(MediaService::class)->url($this->image_path);
    }

    public function getEffectivePriceAttribute(): float
    {
        if ($this->has_active_discount) {
            return (float) $this->discount_price;
        }

        return (float) $this->price;
    }

    public function getDiscountPercentageAttribute(): ?int
    {
        if ($this->has_active_discount && (float) $this->price > 0) {
            return (int) round((((float) $this->price - (float) $this->discount_price) / (float) $this->price) * 100);
        }

        return null;
    }

    public function getHasActiveDiscountAttribute(): bool
    {
        return (bool) $this->is_discount_active
            && $this->discount_price !== null
            && (float) $this->discount_price > 0
            && (float) $this->discount_price < (float) $this->price;
    }

    public function priceForChannel(?string $channel = null): float
    {
        $channelKey = strtoupper(trim((string) $channel));
        if (! $this->is_merchant_price_active || ! in_array($channelKey, Order::MerchantChannels, true)) {
            return (float) $this->effective_price;
        }

        $prices = is_array($this->merchant_prices) ? $this->merchant_prices : [];
        $config = $prices[$channelKey] ?? null;
        if (! is_array($config) || ! isset($config['value']) || (float) $config['value'] <= 0) {
            return (float) $this->effective_price;
        }

        $value = (float) $config['value'];
        if (($config['type'] ?? 'nominal') === 'percent') {
            return (float) round((float) $this->price * (1 + ($value / 100)));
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

    /** @return array<string, array{type: string, value: float, fee_type?: string, fee_value?: float}>|null */
    public static function sanitizeMerchantPrices(mixed $raw): ?array
    {
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }
        if (! is_array($raw)) {
            return null;
        }

        $clean = [];
        foreach (Order::MerchantChannels as $channel) {
            $entry = $raw[$channel] ?? null;
            if (! is_array($entry)) {
                continue;
            }
            $value = isset($entry['value']) && $entry['value'] !== '' ? (float) $entry['value'] : 0.0;
            $feeValue = isset($entry['fee_value']) && $entry['fee_value'] !== '' ? (float) $entry['fee_value'] : 0.0;
            if ($value <= 0 && $feeValue <= 0) {
                continue;
            }
            $type = ($entry['type'] ?? 'nominal') === 'percent' ? 'percent' : 'nominal';
            $feeType = ($entry['fee_type'] ?? 'percent') === 'nominal' ? 'nominal' : 'percent';

            $item = [
                'type' => $type,
                'value' => $type === 'percent' ? min(500.0, max(0.0, $value)) : min(999999999.99, max(0.0, $value)),
            ];

            if ($feeValue > 0) {
                $item['fee_type'] = $feeType;
                $item['fee_value'] = $feeType === 'percent'
                    ? round(min(100.0, max(0.0, $feeValue)), 2)
                    : round(min(999999999.99, max(0.0, $feeValue)), 2);
            }

            $clean[$channel] = $item;
        }

        return $clean === [] ? null : $clean;
    }
}
