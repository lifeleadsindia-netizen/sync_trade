<?php

namespace Tests\Feature;

use App\Models\StakingIncome;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardRateInvestmentCardsTest extends TestCase
{
    /** @var array<int, int> */
    private array $createdIds = [];

    protected function tearDown(): void
    {
        if (! empty($this->createdIds)) {
            StakingIncome::whereIn('id', $this->createdIds)->delete();
        }

        parent::tearDown();
    }

    public function test_admin_dashboard_displays_total_investment_sum_cards_for_5_7_and_10_percent_rates(): void
    {
        $baseSums = [
            5 => (float) StakingIncome::where('status', 'Paid')->where('rate', 5)->sum('total_investment'),
            7 => (float) StakingIncome::where('status', 'Paid')->where('rate', 7)->sum('total_investment'),
            10 => (float) StakingIncome::where('status', 'Paid')->where('rate', 10)->sum('total_investment'),
        ];

        $stakingId = (int) (DB::table('staking_details')->value('id') ?? 1);

        $paid5 = StakingIncome::create([
            'staking_id' => $stakingId,
            'date' => now()->toDateString(),
            'memberid' => 'RATE5TEST',
            'total_investment' => 150.25,
            'rate' => 5,
            'amount' => 0.25,
            'installment' => 1,
            'status' => 'Paid',
        ]);
        $this->createdIds[] = $paid5->id;

        $unpaid7 = StakingIncome::create([
            'staking_id' => $stakingId,
            'date' => now()->toDateString(),
            'memberid' => 'RATE7UNPAID',
            'total_investment' => 999.00,
            'rate' => 7,
            'amount' => 1.00,
            'installment' => 1,
            'status' => 'Pending',
        ]);
        $this->createdIds[] = $unpaid7->id;

        $response = $this->withSession([
            'ADMIN_LOGIN' => true,
            'ADMIN_ID' => 'admin',
        ])->get('/hdgteyusjasget/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Total Investment (5%)');
        $response->assertSee('$ '.number_format($baseSums[5] + 150.25, 2));
        $response->assertSee('Total Investment (7%)');
        $response->assertSee('$ '.number_format($baseSums[7], 2));
        $response->assertSee('Total Investment (10%)');
        $response->assertSee('$ '.number_format($baseSums[10], 2));
    }
}
