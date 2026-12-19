<?php

namespace App\Models;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinancialJournal extends Model
{
    use BelongsToShop, HasFactory, SoftDeletes;

    public const TypeIncome = 'INCOME';

    public const TypeExpense = 'EXPENSE';

    public const Categories = [
        'Beban Operasional',
        'Gaji Karyawan',
        'Sewa & Utilitas',
        'Belanja Bahan',
        'Marketing & Promosi',
        'Pemasukan Lainnya',
        'Penyesuaian Modal',
        'Lainnya',
    ];

    protected $fillable = [
        'shop_id',
        'branch_id',
        'entry_date',
        'type',
        'category',
        'description',
        'amount',
        'payment_method',
        'reference_no',
        'source_type',
        'source_id',
        'created_by',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
