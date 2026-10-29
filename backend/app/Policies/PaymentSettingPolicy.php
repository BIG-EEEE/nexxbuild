<?php

namespace App\Policies;

use App\Models\PaymentSetting;
use App\Models\User;

/**
 * Payment credentials are platform-identity-level, not ordinary commerce
 * operations — gated on `manage-settings` (Super Admin only), the same
 * boundary SiteSetting/PricingSetting already use, not `manage-products`.
 */
class PaymentSettingPolicy
{
    public function view(User $user, PaymentSetting $paymentSetting): bool
    {
        return $user->can('manage-settings');
    }

    public function update(User $user, PaymentSetting $paymentSetting): bool
    {
        return $user->can('manage-settings');
    }
}
