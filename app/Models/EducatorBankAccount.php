<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Where a teacher's study material earnings are transferred. Only the teacher and the admin see it;
 * the account number and PAN are stored encrypted.
 */
class EducatorBankAccount extends Model
{
    public const ACCOUNT_TYPES = ['savings' => 'Savings', 'current' => 'Current'];

    protected $fillable = [
        'educator_id',
        'account_holder_name',
        'bank_name',
        'branch_name',
        'account_number',
        'ifsc_code',
        'account_type',
        'upi_id',
        'pan_number',
    ];

    protected $hidden = ['account_number', 'pan_number'];

    protected function casts(): array
    {
        return [
            'account_number' => 'encrypted',
            'pan_number' => 'encrypted',
        ];
    }

    public function educator(): BelongsTo
    {
        return $this->belongsTo(Educator::class);
    }

    /** "XXXX1234" */
    public function maskedNumber(): string
    {
        return 'XXXX'.substr((string) $this->account_number, -4);
    }

    /** "State Bank of India, XXXX1234" */
    public function label(): string
    {
        return $this->bank_name.', '.$this->maskedNumber();
    }

    public function accountTypeLabel(): string
    {
        return self::ACCOUNT_TYPES[$this->account_type] ?? ucfirst((string) $this->account_type);
    }
}
