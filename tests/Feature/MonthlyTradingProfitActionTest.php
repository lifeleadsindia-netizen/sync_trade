<?php

namespace Tests\Feature;

use App\Models\MemberDetail;
use App\Models\StakingDetail;
use App\Models\StakingIncome;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Tests\TestCase;

class MonthlyTradingProfitActionTest extends TestCase
{
    private string $memberId;

    private ?StakingDetail $staking = null;

    private ?StakingIncome $stakingIncome = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);

        $this->memberId = 'ROIMEM'.rand(10000, 99999);
        MemberDetail::create([
            'memberid' => $this->memberId,
            'sponsorid' => 'Root',
            'name' => 'ROI Action Member',
            'mobile' => '98'.rand(10000000, 99999999),
            'email' => 'roiaction'.rand(1000, 9999).'@test.com',
            'password' => bcrypt('password123'),
            'country' => 'India',
            'status' => 'Active',
        ]);

        $this->staking = StakingDetail::create([
            'memberid' => $this->memberId,
            'invest_date' => now(),
            'invest_amount' => 100,
            'package' => 'Package1',
            'trade_percentage' => 70,
            'trading_wallet_amount' => 70,
            'txnid' => 'STK/ACT'.rand(1000, 9999),
            'order_id' => 'ODACT'.rand(1000, 9999),
            'installments' => 1,
            'status' => 'Active',
        ]);

        $this->stakingIncome = StakingIncome::create([
            'staking_id' => $this->staking->id,
            'date' => now()->toDateString(),
            'memberid' => $this->memberId,
            'total_investment' => 70,
            'rate' => 5,
            'amount' => 0.15,
            'installment' => 1,
            'status' => 'Paid',
        ]);
    }

    protected function tearDown(): void
    {
        if ($this->stakingIncome) {
            StakingIncome::where('id', $this->stakingIncome->id)->delete();
        }
        if ($this->staking) {
            StakingDetail::where('id', $this->staking->id)->delete();
        }
        MemberDetail::where('memberid', $this->memberId)->delete();

        parent::tearDown();
    }

    public function test_guest_cannot_toggle_monthly_trading_profit_action(): void
    {
        $this->post('/hdgteyusjasget/income/monthly-trading-profit/toggle-action', [
            'id' => $this->stakingIncome->id,
        ])->assertRedirect('/hdgteyusjasget');
    }

    public function test_admin_can_view_and_toggle_action_column_between_pending_and_submitted(): void
    {
        $this->assertEquals('Pending', $this->stakingIncome->fresh()->action_status);

        $adminPage = $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->get('/hdgteyusjasget/income/monthly-trading-profit');

        $adminPage->assertStatus(200);
        $adminPage->assertSee($this->memberId);
        $this->assertMatchesRegularExpression('/<th>Broker Investment Status<\/th>\s*<th>Status<\/th>/', $adminPage->getContent());

        // Toggle Pending -> Submitted via JSON
        $toSubmitted = $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->postJson(route('admin.income.monthlyTradingProfit.toggleAction'), [
                'id' => $this->stakingIncome->id,
            ]);

        $toSubmitted->assertStatus(200)
            ->assertJson([
                'status' => true,
                'id' => $this->stakingIncome->id,
                'new_action' => 'Submitted',
            ]);
        $this->assertEquals('Submitted', $this->stakingIncome->fresh()->action_status);

        // Toggle Submitted -> Pending via standard POST
        $toPending = $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->post(route('admin.income.monthlyTradingProfit.toggleAction'), [
                'id' => $this->stakingIncome->id,
            ]);

        $toPending->assertRedirect();
        $toPending->assertSessionHas('wMessage');
        $this->assertEquals('Pending', $this->stakingIncome->fresh()->action_status);
    }

    public function test_member_panel_shows_action_column_and_reflects_admin_updates(): void
    {
        // Initially Pending
        $memberPagePending = $this->withSession(['MEMBER_ID' => $this->memberId, 'country' => 'India'])
            ->get('/member/income/monthly-trading-profit');

        $memberPagePending->assertStatus(200);
        $this->assertMatchesRegularExpression('/<th>Broker Investment Status<\/th>\s*<th>Status<\/th>/', $memberPagePending->getContent());
        $memberPagePending->assertSee('Pending');

        // Admin switches to Submitted
        $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->postJson(route('admin.income.monthlyTradingProfit.toggleAction'), [
                'id' => $this->stakingIncome->id,
            ])
            ->assertStatus(200);

        $memberPageSubmitted = $this->withSession(['MEMBER_ID' => $this->memberId, 'country' => 'India'])
            ->get('/member/income/monthly-trading-profit');

        $memberPageSubmitted->assertStatus(200);
        $memberPageSubmitted->assertSee('Submitted');
    }
}
