<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Commission;
use Illuminate\Support\Facades\DB;


class CommissionService
{
    /**
     * Calculate and distribute commission for a completed order.
     */
    public function calculateAndDistribute(Order $order): void
    {
        if ($order->status !== 'completed') {
            return;
        }

        DB::transaction(function () use ($order) {
            // Load relations (adjust if your models differ)
            $vendor = $order->vendor;
            $driver = $order->driver;

            // Defensive checks
            if (!$vendor) {
                throw new \RuntimeException('Vendor is required to calculate commission.');
            }

            $defaultRate = (float) config('app.default_commission_rate', 0);


            // Manual override rules:
            // - If vendor has custom_commission_rate, use it for platform_commission
            // - Otherwise use global default (automatic)
            $vendorRate = $vendor->custom_commission_rate;

            $calculationType = $vendorRate !== null ? 'manual_override' : 'automatic';
            $rateToUse = $vendorRate !== null ? (float) $vendorRate : $defaultRate;

            // Amount calculation:
            // Using order->total_price as the commission base.
            $base = (float) $order->total_price;
            $platformCommission = round($base * ($rateToUse / 100), 2);

            // Persist commission log (platform commission)
            Commission::create([
                'order_id' => $order->id,
                'recipient_role' => 'platform',
                'amount' => $platformCommission,
                'calculation_type' => $calculationType,
            ]);

            // Update order snapshot field if desired
            $order->platform_commission = $platformCommission;
            $order->save();

            // Driver commission distribution (optional)
            // If you want driver to receive a commission portion, decide the business rules.
            // For now, we treat driver commission as 0 (no additional commission record).
            // If driver has a custom_commission_rate and you have a driver wallet system,
            // implement here.

            // Example placeholder for driver distribution:
            if ($driver) {
                // Manual override for driver commission portion could go here.
                // $driverRate = $driver->custom_commission_rate;
                // compute driverAmount and update driver wallet.
            }
        }, 3);
    }
}

