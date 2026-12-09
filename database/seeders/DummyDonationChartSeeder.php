<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\Donation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DummyDonationChartSeeder extends Seeder
{
    /**
     * Seed 40 realistic donations (mix of paid and pending) distributed across January to December 2026
     * so all Admin Dashboard charts display rich, populated data.
     */
    public function run(): void
    {
        $campaigns = Campaign::query()->active()->orderBy('id')->get();

        if ($campaigns->isEmpty()) {
            $this->call(CampaignSeeder::class);
            $campaigns = Campaign::query()->active()->orderBy('id')->get();
        }

        if ($campaigns->isEmpty()) {
            return;
        }

        $campaignCount = $campaigns->count();

        /**
         * 40 donations distributed from Jan 2026 through Dec 2026 (31 paid, 9 pending),
         * including returning donor emails for realistic unique-donor vs transaction bar charts
         * and recent late-Nov/early-Dec entries for the 7-day rolling week chart.
         *
         * @var list<array{month: int, day: int, hour: int, minute: int, email: string, amount: int, status: string}>
         */
        $entries = [
            // Januari 2026 (3)
            ['month' => 1, 'day' => 5, 'hour' => 9, 'minute' => 15, 'email' => 'budi.santoso@gmail.com', 'amount' => 150000, 'status' => Donation::STATUS_PAID],
            ['month' => 1, 'day' => 14, 'hour' => 13, 'minute' => 40, 'email' => 'siti.rahma@gmail.com', 'amount' => 250000, 'status' => Donation::STATUS_PAID],
            ['month' => 1, 'day' => 23, 'hour' => 17, 'minute' => 10, 'email' => 'andi.wijaya@yahoo.com', 'amount' => 100000, 'status' => Donation::STATUS_PENDING],

            // Februari 2026 (3)
            ['month' => 2, 'day' => 4, 'hour' => 8, 'minute' => 30, 'email' => 'dewi.lestari@gmail.com', 'amount' => 300000, 'status' => Donation::STATUS_PAID],
            ['month' => 2, 'day' => 16, 'hour' => 11, 'minute' => 20, 'email' => 'rafly.firdaus@gmail.com', 'amount' => 500000, 'status' => Donation::STATUS_PAID],
            ['month' => 2, 'day' => 25, 'hour' => 15, 'minute' => 45, 'email' => 'nadia.putri@outlook.com', 'amount' => 75000, 'status' => Donation::STATUS_PENDING],

            // Maret 2026 (3)
            ['month' => 3, 'day' => 6, 'hour' => 10, 'minute' => 5, 'email' => 'rizky.pratama@gmail.com', 'amount' => 200000, 'status' => Donation::STATUS_PAID],
            ['month' => 3, 'day' => 17, 'hour' => 14, 'minute' => 50, 'email' => 'budi.santoso@gmail.com', 'amount' => 350000, 'status' => Donation::STATUS_PAID],
            ['month' => 3, 'day' => 28, 'hour' => 19, 'minute' => 15, 'email' => 'fitri.handayani@gmail.com', 'amount' => 125000, 'status' => Donation::STATUS_PAID],

            // April 2026 (3)
            ['month' => 4, 'day' => 3, 'hour' => 9, 'minute' => 25, 'email' => 'bagas.setiawan@gmail.com', 'amount' => 250000, 'status' => Donation::STATUS_PAID],
            ['month' => 4, 'day' => 15, 'hour' => 12, 'minute' => 10, 'email' => 'citra.kirana@gmail.com', 'amount' => 450000, 'status' => Donation::STATUS_PAID],
            ['month' => 4, 'day' => 24, 'hour' => 16, 'minute' => 35, 'email' => 'dimas.saputra@gmail.com', 'amount' => 50000, 'status' => Donation::STATUS_PENDING],

            // Mei 2026 (3)
            ['month' => 5, 'day' => 7, 'hour' => 8, 'minute' => 55, 'email' => 'ayu.ningrum@gmail.com', 'amount' => 500000, 'status' => Donation::STATUS_PAID],
            ['month' => 5, 'day' => 18, 'hour' => 13, 'minute' => 20, 'email' => 'hendra.kusuma@gmail.com', 'amount' => 175000, 'status' => Donation::STATUS_PAID],
            ['month' => 5, 'day' => 27, 'hour' => 18, 'minute' => 0, 'email' => 'laila.amalia@gmail.com', 'amount' => 100000, 'status' => Donation::STATUS_PENDING],

            // Juni 2026 (3)
            ['month' => 6, 'day' => 5, 'hour' => 9, 'minute' => 40, 'email' => 'fajar.nugroho@gmail.com', 'amount' => 300000, 'status' => Donation::STATUS_PAID],
            ['month' => 6, 'day' => 14, 'hour' => 14, 'minute' => 15, 'email' => 'siti.rahma@gmail.com', 'amount' => 200000, 'status' => Donation::STATUS_PAID],
            ['month' => 6, 'day' => 26, 'hour' => 16, 'minute' => 50, 'email' => 'intan.permata@gmail.com', 'amount' => 750000, 'status' => Donation::STATUS_PAID],

            // Juli 2026 (3)
            ['month' => 7, 'day' => 4, 'hour' => 10, 'minute' => 10, 'email' => 'yoga.pradana@gmail.com', 'amount' => 400000, 'status' => Donation::STATUS_PAID],
            ['month' => 7, 'day' => 16, 'hour' => 15, 'minute' => 25, 'email' => 'maya.sari@gmail.com', 'amount' => 250000, 'status' => Donation::STATUS_PAID],
            ['month' => 7, 'day' => 28, 'hour' => 18, 'minute' => 30, 'email' => 'rehan.maulana@gmail.com', 'amount' => 150000, 'status' => Donation::STATUS_PENDING],

            // Agustus 2026 (3)
            ['month' => 8, 'day' => 6, 'hour' => 8, 'minute' => 45, 'email' => 'tiara.anjani@gmail.com', 'amount' => 600000, 'status' => Donation::STATUS_PAID],
            ['month' => 8, 'day' => 17, 'hour' => 12, 'minute' => 30, 'email' => 'rafly.firdaus@gmail.com', 'amount' => 350000, 'status' => Donation::STATUS_PAID],
            ['month' => 8, 'day' => 26, 'hour' => 17, 'minute' => 5, 'email' => 'galih.prabowo@gmail.com', 'amount' => 100000, 'status' => Donation::STATUS_PENDING],

            // September 2026 (3)
            ['month' => 9, 'day' => 8, 'hour' => 9, 'minute' => 20, 'email' => 'ratna.wulandari@gmail.com', 'amount' => 275000, 'status' => Donation::STATUS_PAID],
            ['month' => 9, 'day' => 19, 'hour' => 13, 'minute' => 45, 'email' => 'wahyu.hidayat@gmail.com', 'amount' => 500000, 'status' => Donation::STATUS_PAID],
            ['month' => 9, 'day' => 29, 'hour' => 19, 'minute' => 10, 'email' => 'dewi.lestari@gmail.com', 'amount' => 150000, 'status' => Donation::STATUS_PAID],

            // Oktober 2026 (3)
            ['month' => 10, 'day' => 5, 'hour' => 10, 'minute' => 0, 'email' => 'kartika.dewi@gmail.com', 'amount' => 450000, 'status' => Donation::STATUS_PAID],
            ['month' => 10, 'day' => 16, 'hour' => 14, 'minute' => 25, 'email' => 'ilham.akbar@gmail.com', 'amount' => 300000, 'status' => Donation::STATUS_PAID],
            ['month' => 10, 'day' => 27, 'hour' => 16, 'minute' => 50, 'email' => 'bagas.setiawan@gmail.com', 'amount' => 200000, 'status' => Donation::STATUS_PENDING],

            // November 2026 (5 - includes late Nov dates inside rolling 7-day window)
            ['month' => 11, 'day' => 6, 'hour' => 9, 'minute' => 15, 'email' => 'nabila.azzahra@gmail.com', 'amount' => 350000, 'status' => Donation::STATUS_PAID],
            ['month' => 11, 'day' => 15, 'hour' => 11, 'minute' => 40, 'email' => 'putra.mahendra@gmail.com', 'amount' => 1000000, 'status' => Donation::STATUS_PAID],
            ['month' => 11, 'day' => 27, 'hour' => 14, 'minute' => 10, 'email' => 'citra.kirana@gmail.com', 'amount' => 250000, 'status' => Donation::STATUS_PAID],
            ['month' => 11, 'day' => 29, 'hour' => 16, 'minute' => 30, 'email' => 'kevin.sanjaya@gmail.com', 'amount' => 175000, 'status' => Donation::STATUS_PENDING],
            ['month' => 11, 'day' => 30, 'hour' => 18, 'minute' => 20, 'email' => 'ayu.ningrum@gmail.com', 'amount' => 400000, 'status' => Donation::STATUS_PAID],

            // Desember 2026 (5 - spread across Dec 1-3 for weekly, monthly, yearly, and latest 5 views)
            ['month' => 12, 'day' => 1, 'hour' => 8, 'minute' => 30, 'email' => 'alif.rahman@gmail.com', 'amount' => 500000, 'status' => Donation::STATUS_PAID],
            ['month' => 12, 'day' => 1, 'hour' => 15, 'minute' => 45, 'email' => 'zahra.khairunnisa@gmail.com', 'amount' => 150000, 'status' => Donation::STATUS_PENDING],
            ['month' => 12, 'day' => 2, 'hour' => 10, 'minute' => 20, 'email' => 'rafly.firdaus@gmail.com', 'amount' => 750000, 'status' => Donation::STATUS_PAID],
            ['month' => 12, 'day' => 2, 'hour' => 17, 'minute' => 5, 'email' => 'dina.oktaviani@gmail.com', 'amount' => 250000, 'status' => Donation::STATUS_PAID],
            ['month' => 12, 'day' => 3, 'hour' => 9, 'minute' => 50, 'email' => 'farhan.hakim@gmail.com', 'amount' => 350000, 'status' => Donation::STATUS_PAID],
        ];

        $appTimezone = (string) config('app.timezone', 'UTC');

        foreach ($entries as $index => $entry) {
            $snapToken = sprintf('dummy-chart-2026-%02d', $index + 1);
            $campaign = $campaigns[$index % $campaignCount];

            $timestamp = Carbon::create(
                2026,
                $entry['month'],
                $entry['day'],
                $entry['hour'],
                $entry['minute'],
                0,
                'Asia/Jakarta',
            )->setTimezone($appTimezone);

            $existing = Donation::query()
                ->where('snap_token', $snapToken)
                ->first();

            if ($existing !== null) {
                continue;
            }

            $donation = new Donation([
                'campaign_id' => $campaign->id,
                'donor_email' => $entry['email'],
                'amount' => $entry['amount'],
                'status_pembayaran' => $entry['status'],
                'snap_token' => $snapToken,
            ]);

            $donation->timestamps = false;
            $donation->created_at = $timestamp;
            $donation->updated_at = $timestamp;
            $donation->save();

            if ($entry['status'] === Donation::STATUS_PAID) {
                $campaign->increment('current_amount', $entry['amount']);
            }
        }
    }
}
