<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:120'],
            'company_phone' => ['nullable', 'string', 'max:30'],
            'company_address' => ['nullable', 'string', 'max:255'],
            'company_representative' => ['nullable', 'string', 'max:120'],
            'service_charge_type' => ['required', 'in:percent,fixed'],
            'service_charge_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'service_charge_fixed' => ['required', 'numeric', 'min:0'],
            'min_daily_installment' => ['required', 'numeric', 'min:1'],
            'max_daily_installment' => ['required', 'numeric', 'gte:min_daily_installment'],
            'daily_installment_presets' => ['required', 'regex:/^\d+(,\d+)*$/'],
            'overdue_block_days' => ['required', 'integer', 'min:0', 'max:365'],
            'installment_start' => ['required', 'in:after_delivery,on_confirm'],
            'late_fee_enabled' => ['nullable', 'boolean'],
            'late_fee_amount' => ['required', 'numeric', 'min:0'],
            'trade_license_required' => ['nullable', 'boolean'],
            'allow_wallet_before_approval' => ['nullable', 'boolean'],
            'voucher_terms' => ['required', 'string', 'max:3000'],
            'credit_requires_field_verification' => ['nullable', 'boolean'],
            'credit_single_open_purchase' => ['nullable', 'boolean'],
            'field_manager_review' => ['nullable', 'boolean'],
            'field_require_gps' => ['nullable', 'boolean'],
            'field_require_photo' => ['nullable', 'boolean'],
            'cashback_credit_enabled' => ['nullable', 'boolean'],
            'credit_limit_options' => ['required', 'regex:/^\s*\d+(\s*,\s*\d+)*\s*$/'],
            'cash_service_charge_type' => ['required', 'in:percent,fixed'],
            'cash_service_charge_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'cash_service_charge_fixed' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'delivery_charge_cash' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'delivery_charge_credit' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'delivery_free_above' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'delivery_days_cash' => ['required', 'integer', 'min:0', 'max:90'],
            'delivery_days_credit' => ['required', 'integer', 'min:0', 'max:90'],
        ];
    }
}
