<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentMethodSetting extends Model
{
    protected $table = 'payment_method_settings';

    protected $primaryKey = 'code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'code',
        'name',
        'name_th',
        'group',
        'is_enabled',
        'sort',
    ];

    public function isEnabled(): bool
    {
        return strtoupper((string) $this->is_enabled) === 'Y';
    }
}
