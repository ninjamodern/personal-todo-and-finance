<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    public const TYPES = [
        'cash' => 'Cash (Dompet)',
        'bank' => 'Rekening Bank',
        'ewallet' => 'E-Wallet',
    ];

    protected $fillable = [
        'user_id',
        'name',
        'account_number',
        'type',
        'initial_balance',
        'color',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'initial_balance' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'wallet_id');
    }

    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(Transaction::class, 'destination_wallet_id')
            ->where('type', 'transfer');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? 'Lainnya';
    }

    public function displayName(): string
    {
        return $this->account_number
            ? "{$this->name} ({$this->account_number})"
            : $this->name;
    }

    /**
     * Auto-detect brand logo/icon metadata from wallet name & type.
     *
     * @return array{kind: 'brand'|'cash'|'bank'|'ewallet', code: string, bg: string, text: string, accent?: string}
     */
    public function iconMeta(): array
    {
        $name = strtolower(trim($this->name));

        $brands = [
            ['keys' => ['bca'], 'code' => 'BCA', 'bg' => '#00529C', 'text' => '#ffffff', 'accent' => '#00A3E0'],
            ['keys' => ['bri', 'brimo'], 'code' => 'BRI', 'bg' => '#00529C', 'text' => '#ffffff', 'accent' => '#F37021'],
            ['keys' => ['mandiri', 'livin'], 'code' => 'MDR', 'bg' => '#003D79', 'text' => '#ffffff', 'accent' => '#FDB813'],
            ['keys' => ['bni', 'wondr'], 'code' => 'BNI', 'bg' => '#F15A22', 'text' => '#ffffff', 'accent' => '#006874'],
            ['keys' => ['bsi', 'syariah'], 'code' => 'BSI', 'bg' => '#00A39D', 'text' => '#ffffff', 'accent' => '#F8AD3C'],
            ['keys' => ['cimb', 'niaga', 'octo'], 'code' => 'CIMB', 'bg' => '#790008', 'text' => '#ffffff', 'accent' => '#ED1C24'],
            ['keys' => ['jago'], 'code' => 'JAGO', 'bg' => '#FFAE00', 'text' => '#1e293b', 'accent' => '#6D28D9'],
            ['keys' => ['seabank'], 'code' => 'SEA', 'bg' => '#FF5500', 'text' => '#ffffff', 'accent' => '#FF9900'],
            ['keys' => ['blu'], 'code' => 'blu', 'bg' => '#00C2CB', 'text' => '#ffffff', 'accent' => '#00529C'],
            ['keys' => ['btn'], 'code' => 'BTN', 'bg' => '#00529C', 'text' => '#ffffff', 'accent' => '#FFD100'],
            ['keys' => ['permata'], 'code' => 'PRM', 'bg' => '#007A33', 'text' => '#ffffff', 'accent' => '#84BD00'],
            ['keys' => ['danamon'], 'code' => 'BDMN', 'bg' => '#F37021', 'text' => '#ffffff', 'accent' => '#FDB913'],
            ['keys' => ['ocbc'], 'code' => 'OCBC', 'bg' => '#ED1C24', 'text' => '#ffffff', 'accent' => '#1e293b'],
            ['keys' => ['jenius', 'btpn'], 'code' => 'JNS', 'bg' => '#00AEEF', 'text' => '#ffffff', 'accent' => '#00529C'],
            ['keys' => ['allo'], 'code' => 'ALLO', 'bg' => '#7C3AED', 'text' => '#ffffff', 'accent' => '#F59E0B'],
            ['keys' => ['neo', 'bnc'], 'code' => 'NEO', 'bg' => '#FACC15', 'text' => '#1e293b', 'accent' => '#1e293b'],
            ['keys' => ['gopay', 'gojek'], 'code' => 'GoPay', 'bg' => '#00AED6', 'text' => '#ffffff', 'accent' => '#00880D'],
            ['keys' => ['ovo'], 'code' => 'OVO', 'bg' => '#4C3494', 'text' => '#ffffff', 'accent' => '#8B5CF6'],
            ['keys' => ['dana'], 'code' => 'DANA', 'bg' => '#118EEA', 'text' => '#ffffff', 'accent' => '#38BDF8'],
            ['keys' => ['shopee', 'spay'], 'code' => 'SPay', 'bg' => '#EE4D2D', 'text' => '#ffffff', 'accent' => '#FF7337'],
            ['keys' => ['linkaja'], 'code' => 'Link', 'bg' => '#E31E24', 'text' => '#ffffff', 'accent' => '#991B1B'],
            ['keys' => ['paypal'], 'code' => 'PP', 'bg' => '#003087', 'text' => '#ffffff', 'accent' => '#009CDE'],
        ];

        foreach ($brands as $brand) {
            foreach ($brand['keys'] as $keyword) {
                if (str_contains($name, $keyword)) {
                    return [
                        'kind' => 'brand',
                        'code' => $brand['code'],
                        'bg' => $brand['bg'],
                        'text' => $brand['text'],
                        'accent' => $brand['accent'],
                    ];
                }
            }
        }

        if ($this->type === 'cash' || str_contains($name, 'cash') || str_contains($name, 'tunai') || str_contains($name, 'dompet')) {
            return [
                'kind' => 'cash',
                'code' => 'CASH',
                'bg' => $this->color ?: '#059669',
                'text' => '#ffffff',
            ];
        }

        if ($this->type === 'ewallet') {
            return [
                'kind' => 'ewallet',
                'code' => 'EW',
                'bg' => $this->color ?: '#0ea5e9',
                'text' => '#ffffff',
            ];
        }

        return [
            'kind' => 'bank',
            'code' => 'BANK',
            'bg' => $this->color ?: '#334155',
            'text' => '#ffffff',
        ];
    }

    public function currentBalance(): float
    {
        $income = (float) Transaction::query()
            ->where('wallet_id', $this->id)
            ->where('type', 'income')
            ->sum('total_amount');

        $expense = (float) Transaction::query()
            ->where('wallet_id', $this->id)
            ->where('type', 'expense')
            ->sum('total_amount');

        $transferOut = (float) Transaction::query()
            ->where('wallet_id', $this->id)
            ->where('type', 'transfer')
            ->sum('total_amount');

        $transferIn = (float) Transaction::query()
            ->where('destination_wallet_id', $this->id)
            ->where('type', 'transfer')
            ->sum('total_amount');

        return round((float) $this->initial_balance + $income + $transferIn - $expense - $transferOut, 2);
    }
}
