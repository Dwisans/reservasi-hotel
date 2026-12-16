<?php

namespace Database\Seeders;

use App\Models\Voucher;
use Illuminate\Database\Seeder;

/** Voucher contoh: satu persen (dengan batas diskon) dan satu nominal. */
class VoucherSeeder extends Seeder
{
    public function run(): void
    {
        $vouchers = [
            [
                'code' => 'STAYCATION10', 'type' => Voucher::TYPE_PERCENT, 'value' => 10,
                'min_spend' => 0, 'max_discount' => null,
                'start_date' => '2026-12-01', 'end_date' => '2027-12-31',
                'quota' => 100,
            ],
            [
                'code' => 'NATARU25', 'type' => Voucher::TYPE_PERCENT, 'value' => 25,
                'min_spend' => 1000000, 'max_discount' => 500000,
                'start_date' => '2026-12-01', 'end_date' => '2027-01-31',
                'quota' => 100,
            ],
            [
                'code' => 'HEMAT100', 'type' => Voucher::TYPE_FIXED, 'value' => 100000,
                'min_spend' => 500000, 'max_discount' => null,
                'start_date' => '2026-12-01', 'end_date' => '2027-12-31',
                'quota' => null,
            ],
        ];

        foreach ($vouchers as $voucher) {
            Voucher::updateOrCreate(
                ['code' => $voucher['code']],
                $voucher + ['used_count' => 0, 'is_active' => true]
            );
        }
    }
}
