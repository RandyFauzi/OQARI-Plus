<?php

namespace App\Models;

use App\Services\MediaService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Shop extends Model
{
    use HasFactory;

    protected $hidden = ['gobiz_access_token', 'gobiz_refresh_token'];

    protected static function booted()
    {
        static::saved(function ($shop) {
            if ($shop->wasChanged('slug')) {
                $oldSlug = $shop->getOriginal('slug');
                if ($oldSlug) {
                    ShopSlugHistory::firstOrCreate([
                        'shop_id' => $shop->id,
                        'old_slug' => $oldSlug,
                    ]);
                }
            }
        });
    }

    public const ORDERING_MODE_QR_MENU = 'qr_menu';

    public const ORDERING_MODE_PICKUP_ONLY = 'pickup_only';

    protected $fillable = [
        'name',
        'address',
        'slug',
        'logo_path',
        'primary_color',
        'theme_style',
        'ordering_mode',
        'business_type',
        'sales_modes',
        'onboarding_status',
        'onboarding_step',
        'is_open',
        'allow_negative_stock',
        'slogan',
        'font_family',
        'title_font_family',
        'receipt_header',
        'receipt_footer',
        'receipt_settings',
        'printer_settings',
        'discount_settings',
        'instagram_link',
        'tiktok_link',
        'social_settings',
        'email',
        'whatsapp_number',
        'maps_link',
        'banner_paths',
        'is_banner_active',
        'background_type',
        'background_pattern',
        'background_image_path',
        'background_color',
        'background_overlay_opacity',
        'gobiz_outlet_id',
        'gobiz_access_token',
        'gobiz_refresh_token',
        'gobiz_token_expires_at',
        'operating_hours',
        'landing_page_settings',
        'custom_units',
        'status',
        'trial_ends_at',
        'last_active_at',
        'mrr',
        'suspended_at',
        'suspended_reason',
        'suspended_by',
        'latitude',
        'longitude',
        'attendance_radius_meters',
        'attendance_require_photo',
        'attendance_require_gps',
        'attendance_strict_location',
    ];

    protected $appends = [
        'logo_url',
        'banners',
        'background_image_url',
    ];

    protected $casts = [
        'banner_paths' => 'array',
        'social_settings' => 'array',
        'landing_page_settings' => 'array',
        'operating_hours' => 'array',
        'custom_units' => 'array',
        'sales_modes' => 'array',
        'branches_enabled' => 'boolean',
        'receipt_settings' => 'array',
        'printer_settings' => 'array',
        'discount_settings' => 'array',
        'is_open' => 'boolean',
        'allow_negative_stock' => 'boolean',
        'is_banner_active' => 'boolean',
        'background_overlay_opacity' => 'integer',
        'gobiz_token_expires_at' => 'datetime',
        'trial_ends_at' => 'datetime',
        'last_active_at' => 'datetime',
        'suspended_at' => 'datetime',
        'mrr' => 'decimal:2',
        'latitude' => 'float',
        'longitude' => 'float',
        'attendance_radius_meters' => 'integer',
        'attendance_require_photo' => 'boolean',
        'attendance_require_gps' => 'boolean',
        'attendance_strict_location' => 'boolean',
    ];

    public function hasLocation(): bool
    {
        return ! is_null($this->latitude) && ! is_null($this->longitude);
    }

    /**
     * @return array{latitude: float|null, longitude: float|null, radius: int, source: string, branch_name: string|null}
     */
    public function attendanceLocationFor(?Branch $branch = null): array
    {
        $radius = (int) ($branch?->attendance_radius_meters ?: $this->attendance_radius_meters ?: 100);

        if ($branch && (int) $branch->shop_id === (int) $this->id && $branch->hasLocation()) {
            return [
                'latitude' => (float) $branch->latitude,
                'longitude' => (float) $branch->longitude,
                'radius' => $radius,
                'source' => 'branch',
                'branch_name' => $branch->name,
            ];
        }

        if ($this->hasLocation()) {
            return [
                'latitude' => (float) $this->latitude,
                'longitude' => (float) $this->longitude,
                'radius' => $radius,
                'source' => 'shop',
                'branch_name' => $branch?->name,
            ];
        }

        return [
            'latitude' => null,
            'longitude' => null,
            'radius' => $radius,
            'source' => 'none',
            'branch_name' => $branch?->name,
        ];
    }

    /**
     * @return array{
     *     enabled: bool,
     *     template: string,
     *     headline: string,
     *     subheadline: string,
     *     admin_whatsapp: string,
     *     order_button_label: string,
     *     feedback_button_label: string,
     *     contact_button_label: string,
     * }
     */
    public function landingPageConfig(): array
    {
        $settings = is_array($this->landing_page_settings) ? $this->landing_page_settings : [];
        $adminWhatsapp = trim((string) ($settings['admin_whatsapp'] ?? ''));
        if ($adminWhatsapp === '') {
            $adminWhatsapp = '085252035523';
        }

        return [
            'enabled' => array_key_exists('enabled', $settings) ? (bool) $settings['enabled'] : true,
            'template' => trim((string) ($settings['template'] ?? '')) ?: (string) $this->slug,
            'headline' => trim((string) ($settings['headline'] ?? '')) ?: (string) $this->name,
            'subheadline' => trim((string) ($settings['subheadline'] ?? '')) ?: ($this->slogan ?: 'Selamat datang! Pesan menu favorit Anda dengan cepat atau kirimkan kritik & saran untuk pelayanan terbaik kami.'),
            'admin_whatsapp' => $adminWhatsapp,
            'order_button_label' => trim((string) ($settings['order_button_label'] ?? '')) ?: 'Pesan',
            'feedback_button_label' => trim((string) ($settings['feedback_button_label'] ?? '')) ?: 'Kritik & Saran',
            'contact_button_label' => trim((string) ($settings['contact_button_label'] ?? '')) ?: 'Hubungi Admin',
        ];
    }

    public function landingWhatsappUrl(): string
    {
        $raw = $this->landingPageConfig()['admin_whatsapp'];
        $digits = preg_replace('/\D+/', '', $raw) ?: '6285252035523';
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return 'https://wa.me/'.$digits;
    }

    public function feedbacks()
    {
        return $this->hasMany(ShopFeedback::class);
    }

    /** @return list<string> */
    public function effectiveSalesModes(): array
    {
        $modes = $this->sales_modes;
        if (! is_array($modes) || $modes === []) {
            return ['TAKEAWAY', 'DELIVERY'];
        }

        $filtered = array_values(array_intersect(['DINE_IN', 'TAKEAWAY', 'DELIVERY'], $modes));

        return $filtered !== [] ? $filtered : ['TAKEAWAY', 'DELIVERY'];
    }

    public function allowsDineIn(): bool
    {
        return in_array('DINE_IN', $this->effectiveSalesModes(), true);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function printers()
    {
        return $this->hasMany(Printer::class);
    }

    public function vouchers()
    {
        return $this->hasMany(Voucher::class);
    }

    public function getLogoUrlAttribute()
    {
        return app(MediaService::class)->url($this->logo_path);
    }

    public function getBannersAttribute()
    {
        $value = $this->banner_paths;
        $banners = is_string($value) ? json_decode($value, true) : $value;
        if (! is_array($banners)) {
            return [];
        }

        return array_values(array_filter(array_map(function ($banner) {
            return ! empty($banner) ? app(MediaService::class)->url($banner) : null;
        }, $banners)));
    }

    public function getBackgroundImageUrlAttribute()
    {
        return app(MediaService::class)->url($this->background_image_path);
    }

    public function activeSocialLinks(): array
    {
        $settings = $this->social_settings ?? [];
        $links = [];

        if (($settings['show_whatsapp'] ?? true) && ! empty($this->whatsapp_number)) {
            $num = preg_replace('/[^0-9]/', '', $this->whatsapp_number);
            if (str_starts_with($num, '0')) {
                $num = '62'.substr($num, 1);
            }
            $links['whatsapp'] = [
                'name' => 'WhatsApp',
                'url' => 'https://wa.me/'.$num,
                'icon' => 'fab fa-whatsapp',
                'color' => '#25D366',
                'handle' => $this->whatsapp_number,
            ];
        }

        if (($settings['show_instagram'] ?? true) && ! empty($this->instagram_link)) {
            $handle = trim($this->instagram_link, '@ ');
            $url = str_starts_with($handle, 'http') ? $handle : 'https://instagram.com/'.$handle;
            $links['instagram'] = [
                'name' => 'Instagram',
                'url' => $url,
                'icon' => 'fab fa-instagram',
                'color' => '#E1306C',
                'handle' => '@'.str_replace('https://instagram.com/', '', $handle),
            ];
        }

        if (($settings['show_tiktok'] ?? true) && ! empty($this->tiktok_link)) {
            $handle = trim($this->tiktok_link, '@ ');
            $url = str_starts_with($handle, 'http') ? $handle : 'https://www.tiktok.com/@'.$handle;
            $links['tiktok'] = [
                'name' => 'TikTok',
                'url' => $url,
                'icon' => 'fab fa-tiktok',
                'color' => '#000000',
                'handle' => '@'.str_replace(['https://www.tiktok.com/@', 'https://tiktok.com/@'], '', $handle),
            ];
        }

        if (($settings['show_maps'] ?? true) && ! empty($this->maps_link)) {
            $links['maps'] = [
                'name' => 'Google Maps',
                'url' => $this->maps_link,
                'icon' => 'fas fa-map-marker-alt',
                'color' => '#EA4335',
                'handle' => 'Lokasi Toko',
            ];
        }

        return $links;
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function rawMaterials()
    {
        return $this->hasMany(RawMaterial::class);
    }

    public function stockMutations()
    {
        return $this->hasMany(StockMutation::class);
    }

    public function suspendedBy()
    {
        return $this->belongsTo(User::class, 'suspended_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeSuspended($query)
    {
        return $query->where('status', 'suspended');
    }

    public function scopeSearch($query, ?string $term)
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('slug', 'like', "%{$term}%");
        });
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function lastActivityAt(): ?Carbon
    {
        if ($this->last_active_at !== null) {
            return $this->last_active_at;
        }

        if (array_key_exists('orders_max_created_at', $this->attributes)) {
            return $this->attributes['orders_max_created_at']
                ? Carbon::parse($this->attributes['orders_max_created_at'])
                : null;
        }

        $latestOrderAt = $this->orders()->max('created_at');

        return $latestOrderAt ? Carbon::parse($latestOrderAt) : null;
    }

    // "Dormant" = tidak ada aktivitas order 14 hari terakhir — sinyal churn risk
    // untuk owner platform, bukan status resmi di database.
    public function isDormant(): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        $cutoff = now()->subDays(14);
        $lastActivity = $this->lastActivityAt();

        if ($lastActivity !== null) {
            return $lastActivity->lt($cutoff);
        }

        return $this->created_at !== null && $this->created_at->lt($cutoff);
    }

    public function getInstagramUrlAttribute()
    {
        $link = $this->instagram_link;
        if (empty($link)) {
            return null;
        }

        if (Str::startsWith($link, ['http://', 'https://'])) {
            return $link;
        }

        return 'https://www.instagram.com/'.ltrim($link, '/@');
    }

    public function getWhatsappUrlAttribute()
    {
        $phone = $this->whatsapp_number;
        if (empty($phone)) {
            return null;
        }

        // Clean up the phone number (remove spaces, dashes, plus, parentheses)
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // Replace leading 0 with 62
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        }

        return 'https://wa.me/'.$phone;
    }

    public function getNormalizedOperatingHoursAttribute(): array
    {
        $hours = $this->operating_hours;
        if (empty($hours) || ! is_array($hours)) {
            $hours = [];
        }

        $defaultWeekly = [
            'monday' => ['open' => '08:00', 'close' => '22:00', 'is_closed' => false],
            'tuesday' => ['open' => '08:00', 'close' => '22:00', 'is_closed' => false],
            'wednesday' => ['open' => '08:00', 'close' => '22:00', 'is_closed' => false],
            'thursday' => ['open' => '08:00', 'close' => '21:00', 'is_closed' => false],
            'friday' => ['open' => '08:00', 'close' => '23:00', 'is_closed' => false],
            'saturday' => ['open' => '08:00', 'close' => '23:00', 'is_closed' => false],
            'sunday' => ['open' => '08:00', 'close' => '22:00', 'is_closed' => true],
        ];

        $weekly = $hours['weekly'] ?? null;
        if (! $weekly || ! is_array($weekly)) {
            if (isset($hours['monday']) || isset($hours['sunday'])) {
                $weekly = array_merge($defaultWeekly, array_intersect_key($hours, $defaultWeekly));
            } else {
                $weekly = $defaultWeekly;
            }
        } else {
            $weekly = array_merge($defaultWeekly, $weekly);
        }

        return [
            'weekly' => $weekly,
            'holidays' => $hours['holidays'] ?? [
                ['date' => '2026-08-17', 'name' => 'Hari Kemerdekaan', 'is_closed' => true],
                ['date' => '2026-12-25', 'name' => 'Hari Natal', 'is_closed' => true],
            ],
            'timezone' => $hours['timezone'] ?? 'Asia/Jakarta',
            'auto_close' => (bool) ($hours['auto_close'] ?? true),
            'allow_preorder' => (bool) ($hours['allow_preorder'] ?? false),
        ];
    }

    public function isOpenNow(): bool
    {
        if (! $this->is_open) {
            return false;
        }

        $config = $this->normalized_operating_hours;
        if (! ($config['auto_close'] ?? true)) {
            return (bool) $this->is_open;
        }

        $tz = $config['timezone'] ?? 'Asia/Jakarta';
        try {
            $now = now()->setTimezone($tz);
        } catch (\Throwable $e) {
            $now = now();
        }

        // Check holiday for today
        $todayDate = $now->format('Y-m-d');
        foreach ($config['holidays'] ?? [] as $holiday) {
            if (($holiday['date'] ?? '') === $todayDate) {
                return ! ($holiday['is_closed'] ?? true);
            }
        }

        // Check day of week
        $dayKey = strtolower($now->format('l'));
        $daySchedule = $config['weekly'][$dayKey] ?? null;
        if (! $daySchedule || ! empty($daySchedule['is_closed'])) {
            return false;
        }

        $currentTime = $now->format('H:i');
        $open = $daySchedule['open'] ?? '00:00';
        $close = $daySchedule['close'] ?? '23:59';

        if ($close < $open) {
            // Overnight hours, e.g. 18:00 - 02:00
            return $currentTime >= $open || $currentTime <= $close;
        }

        return $currentTime >= $open && $currentTime <= $close;
    }

    public function domains(): HasMany
    {
        return $this->hasMany(ShopDomain::class);
    }

    public function isPickupOnly(): bool
    {
        return ($this->ordering_mode ?? self::ORDERING_MODE_QR_MENU) === self::ORDERING_MODE_PICKUP_ONLY;
    }

    public function primaryCustomDomain(): HasOne
    {
        return $this->hasOne(ShopDomain::class)
            ->where('status', ShopDomain::STATUS_ACTIVE)
            ->where('is_primary', true);
    }

    public function storefrontBaseUrl(?string $branchSlug = null): string
    {
        $custom = $this->relationLoaded('primaryCustomDomain')
            ? $this->primaryCustomDomain
            : $this->primaryCustomDomain()->first();

        if ($custom) {
            return 'https://'.$custom->domain.($branchSlug ? '/menu/'.$branchSlug : '/menu');
        }

        return $branchSlug
            ? route('shop.branch.menu', ['slug' => $this->slug, 'branchSlug' => $branchSlug])
            : route('shop.menu', ['slug' => $this->slug]);
    }
}
