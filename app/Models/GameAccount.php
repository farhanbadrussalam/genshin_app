<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;

class GameAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'game',
        'uid',
        'nickname',
        'server',
        'ltuid_v2',
        'ltoken_v2',
        'avatar_url',
        'notes',
        'last_synced_at',
        'auto_checkin_enabled',
        'last_checkin_at',
        'last_checkin_status',
        'last_checkin_message',
        'resin_alert_enabled',
        'resin_alert_threshold',
        'last_known_resin',
        'last_known_resin_max',
        'last_resin_synced_at',
        'last_resin_alert_at',
    ];

    /**
     * Sembunyikan cookie sensitif dari array/json serialization
     */
    protected $hidden = [
        'ltuid_v2',
        'ltoken_v2',
    ];

    protected $casts = [
        'last_synced_at'       => 'datetime',
        'auto_checkin_enabled' => 'boolean',
        'resin_alert_enabled'  => 'boolean',
        'last_checkin_at'      => 'datetime',
        'last_resin_synced_at' => 'datetime',
        'last_resin_alert_at'  => 'datetime',
    ];

    /**
     * The "booted" method of the model.
     * Terapkan Multi-Tenancy Data Ownership Scoping & auto-assign user_id
     */
    protected static function booted(): void
    {
        // Global scope: jika request sedang diautentikasi oleh user, batasi hanya akun milik user tsb
        static::addGlobalScope('user_ownership', function (Builder $builder) {
            if (auth()->check()) {
                $builder->where('user_id', auth()->id());
            }
        });

        // Event creating: otomatis isi user_id dari user yang sedang login jika belum diset
        static::creating(function ($account) {
            if (auth()->check() && empty($account->user_id)) {
                $account->user_id = auth()->id();
            }
        });
    }

    /**
     * Kunci enkripsi konsisten lintas environment (Lokal, Docker, & Cloud/Vercel)
     * agar cookie tidak gagal didekripsi saat berpindah environment dengan APP_KEY berbeda.
     */
    protected const COOKIE_CONSISTENT_KEY = 'Xua6e0kqLQJDp5TU8bo0gmGramB4IF7SDCRERcGsSAY=';

    protected static ?Encrypter $cookieEncrypter = null;

    protected static function getCookieEncrypter(): Encrypter
    {
        if (self::$cookieEncrypter === null) {
            $rawKey = env('HOYOLAB_COOKIE_KEY', self::COOKIE_CONSISTENT_KEY);
            if (str_starts_with($rawKey, 'base64:')) {
                $rawKey = substr($rawKey, 7);
            }
            $decodedKey = base64_decode($rawKey, true);
            if ($decodedKey === false || strlen($decodedKey) !== 32) {
                $decodedKey = base64_decode(self::COOKIE_CONSISTENT_KEY, true);
            }
            self::$cookieEncrypter = new Encrypter($decodedKey, 'AES-256-CBC');
        }

        return self::$cookieEncrypter;
    }

    /**
     * Deteksi apakah string merupakan payload ciphertext Laravel (base64 JSON {iv, value, mac})
     */
    public static function isLaravelEncryptedPayload(?string $value): bool
    {
        if (empty($value) || !is_string($value)) {
            return false;
        }

        $trimmed = trim($value);
        if (!str_starts_with($trimmed, 'eyJpdiI6')) {
            return false;
        }

        $decoded = base64_decode($trimmed, true);
        if ($decoded === false) {
            return false;
        }

        $payload = json_decode($decoded, true);
        return is_array($payload) && isset($payload['iv'], $payload['value'], $payload['mac']);
    }

    /**
     * Dekripsi satu lapis menggunakan Dedicated Encrypter maupun APP_KEY aktif
     */
    protected static function decryptSingleLayer(string $payload): ?string
    {
        // 1. Coba dengan Dedicated Consistent Key terlebih dahulu
        try {
            return self::getCookieEncrypter()->decryptString($payload);
        } catch (\Throwable $e) {
            // Lanjut ke fallback APP_KEY
        }

        // 2. Fallback ke Crypt bawaan Laravel (config('app.key'))
        try {
            return Crypt::decryptString($payload);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Dekripsi nilai cookie hingga mendapatkan plaintext asli (mendukung unwrap bila sempat terkena double-encryption).
     * Mengembalikan null jika payload terenkripsi gagal dibuka oleh semua kunci (agar ciphertext 'eyJpdiI6...' tidak pernah bocor ke UI/API).
     */
    protected static function decryptCookieValue(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $current = trim($value);
        $maxLayers = 5;
        $layer = 0;

        while (self::isLaravelEncryptedPayload($current) && $layer < $maxLayers) {
            $decrypted = self::decryptSingleLayer($current);
            if ($decrypted === null) {
                // Gagal mendekripsi payload terenkripsi: jangan pernah bocorkan string 'eyJpdiI6...' ke form/API
                return null;
            }
            $current = trim($decrypted);
            $layer++;
        }

        // Proteksi akhir: jika masih tampak seperti payload terenkripsi setelah batas layer, kembalikan null
        if (self::isLaravelEncryptedPayload($current)) {
            return null;
        }

        return $current !== '' ? $current : null;
    }

    /**
     * Enkripsi plaintext cookie tepat 1 lapis menggunakan kunci yang konsisten.
     */
    protected static function encryptCookieAttribute(string $attributeName, $inputValue, array &$attributes): void
    {
        if ($inputValue === null || trim((string) $inputValue) === '') {
            $attributes[$attributeName] = null;
            return;
        }

        $rawInput = trim((string) $inputValue);

        // Jika input yang masuk berupa ciphertext 'eyJpdiI6...', coba buka ke plaintext dulu
        if (self::isLaravelEncryptedPayload($rawInput)) {
            $plaintext = self::decryptCookieValue($rawInput);

            if ($plaintext === null) {
                // Input adalah ciphertext yang gagal didekripsi (misal kiriman balik dari form yang sempat tercemar).
                // JANGAN timpa nilai lama di database dan JANGAN melakukan double-encryption!
                return;
            }

            $rawInput = $plaintext;
        }

        $attributes[$attributeName] = self::getCookieEncrypter()->encryptString($rawInput);
    }

    /**
     * Mutator & Accessor untuk ltuid_v2 (Terenkripsi konsisten di database)
     */
    public function setLtuidV2Attribute($value): void
    {
        self::encryptCookieAttribute('ltuid_v2', $value, $this->attributes);
    }

    public function getLtuidV2Attribute($value): ?string
    {
        return self::decryptCookieValue($value);
    }

    /**
     * Mutator & Accessor untuk ltoken_v2 (Terenkripsi konsisten di database)
     */
    public function setLtokenV2Attribute($value): void
    {
        self::encryptCookieAttribute('ltoken_v2', $value, $this->attributes);
    }

    public function getLtokenV2Attribute($value): ?string
    {
        return self::decryptCookieValue($value);
    }

    /**
     * Daftar game yang didukung
     */
    public static function supportedGames(): array
    {
        return [
            'genshin_impact' => 'Genshin Impact',
            'honkai_star_rail' => 'Honkai: Star Rail',
            'zenless_zone_zero' => 'Zenless Zone Zero',
        ];
    }

    /**
     * Daftar server yang didukung
     */
    public static function supportedServers(): array
    {
        return [
            'asia' => 'Asia',
            'na'   => 'America (NA)',
            'eu'   => 'Europe (EU)',
            'cht'  => 'TW/HK/MO (CHT)',
        ];
    }

    /**
     * Label game yang terbaca manusia
     */
    public function getGameLabelAttribute(): string
    {
        return self::supportedGames()[$this->game] ?? $this->game;
    }

    /**
     * Label server yang terbaca manusia
     */
    public function getServerLabelAttribute(): string
    {
        return self::supportedServers()[$this->server] ?? $this->server;
    }

    /**
     * Cek apakah akun memiliki cookie HoYoLAB yang lengkap
     */
    public function hasHoyoLabCookies(): bool
    {
        return !empty($this->ltuid_v2) && !empty($this->ltoken_v2);
    }

    /**
     * Relasi ke User
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Target task yang dimiliki akun game ini
     */
    public function tasks()
    {
        return $this->hasMany(task::class, 'game_account_id');
    }

    /**
     * Karakter yang dimiliki akun game ini
     */
    public function inventoryCharacters()
    {
        return $this->hasMany(InventoryCharacter::class, 'game_account_id');
    }

    /**
     * Senjata yang dimiliki akun game ini
     */
    public function inventoryWeapons()
    {
        return $this->hasMany(InventoryWeapon::class, 'game_account_id');
    }

    /**
     * Artifact yang dimiliki akun game ini
     */
    public function inventoryArtifacts()
    {
        return $this->hasMany(InventoryArtifact::class, 'game_account_id');
    }

    /**
     * Material yang dimiliki akun game ini
     */
    public function inventoryMaterials()
    {
        return $this->hasMany(InventoryMaterial::class, 'game_account_id');
    }

    /**
     * Log check-in harian
     */
    public function dailyCheckinLogs()
    {
        return $this->hasMany(DailyCheckinLog::class, 'game_account_id')->latest('checked_at');
    }

    /**
     * Log alert resin
     */
    public function resinAlerts()
    {
        return $this->hasMany(ResinAlert::class, 'game_account_id')->latest('notified_at');
    }

    /**
     * Alert resin yang belum dibaca
     */
    public function unreadResinAlerts()
    {
        return $this->hasMany(ResinAlert::class, 'game_account_id')->where('is_read', false);
    }
}