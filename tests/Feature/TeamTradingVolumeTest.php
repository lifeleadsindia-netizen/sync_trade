<?php

namespace Tests\Feature;

use App\Models\IbIncome;
use App\Models\IbRate;
use App\Models\MemberDetail;
use App\Models\StakingDetail;
use App\Models\UplineMember;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TeamTradingVolumeTest extends TestCase
{
    /** @var array<int, string> */
    private array $createdMemberIds = [];

    /** @var array<int, int> */
    private array $createdStakingIds = [];

    /** @var array<string, float>|null */
    private ?array $originalIbRates = null;

    protected function setUp(): void
    {
        parent::setUp();

        $ibRow = DB::table('ib_rates')->where('id', 1)->first();
        if ($ibRow) {
            $this->originalIbRates = [];
            for ($i = 1; $i <= 10; $i++) {
                $this->originalIbRates["level_{$i}"] = (float) $ibRow->{"level_{$i}"};
            }
        }
    }

    protected function tearDown(): void
    {
        if ($this->originalIbRates !== null) {
            DB::table('ib_rates')->where('id', 1)->update($this->originalIbRates);
        }
        if (! empty($this->createdStakingIds)) {
            StakingDetail::whereIn('id', $this->createdStakingIds)->delete();
        }
        if (! empty($this->createdMemberIds)) {
            IbIncome::whereIn('memberid', $this->createdMemberIds)->delete();
            UplineMember::whereIn('memberid', $this->createdMemberIds)->delete();
            MemberDetail::whereIn('memberid', $this->createdMemberIds)->delete();
        }

        parent::tearDown();
    }

    private function createMemberWithUpline(string $prefix, string $sponsorId, array $uplines = [], string $ibStatus = 'Active'): MemberDetail
    {
        $memberId = $prefix.rand(10000, 99999);
        $this->createdMemberIds[] = $memberId;

        $member = MemberDetail::create([
            'memberid' => $memberId,
            'sponsorid' => $sponsorId,
            'name' => $memberId,
            'mobile' => '98'.rand(10000000, 99999999),
            'email' => strtolower($memberId).'@test.com',
            'country' => 'India',
            'password' => bcrypt('password123'),
            'status' => 'Active',
            'ib_status' => $ibStatus,
        ]);

        $upline = new UplineMember;
        $upline->memberid = $memberId;
        for ($i = 1; $i <= 10; $i++) {
            $upline->{"upline_{$i}"} = $uplines[$i] ?? null;
        }
        $upline->save();

        return $member;
    }

    private function createStaking(string $memberId, float $investAmount, float $tradingAmount, string $status): StakingDetail
    {
        $staking = StakingDetail::create([
            'memberid' => $memberId,
            'invest_date' => now(),
            'invest_amount' => $investAmount,
            'package' => 'Package1',
            'trade_percentage' => 70,
            'trading_wallet_amount' => $tradingAmount,
            'txnid' => 'STK/TTV'.rand(1000, 9999),
            'order_id' => 'ODTTV'.rand(1000, 9999),
            'installments' => 0,
            'status' => $status,
        ]);

        $this->createdStakingIds[] = $staking->id;

        return $staking;
    }

    public function test_user_helpers_and_dashboard_show_four_team_trading_volume_cards(): void
    {
        $ibSetting = IbRate::getActiveSetting();
        for ($i = 1; $i <= 10; $i++) {
            $ibSetting->{"level_{$i}"} = 2.50;
        }
        $ibSetting->save();

        $leader = $this->createMemberWithUpline('TTV_LDR_', 'Root', [], 'Active');

        // Level 1 member: Active staking $1,000 + Deactive staking $400
        $l1Member = $this->createMemberWithUpline('TTV_L1_', $leader->memberid, [1 => $leader->memberid]);
        $this->createStaking($l1Member->memberid, 1400, 1000.00, 'Active');
        $this->createStaking($l1Member->memberid, 500, 400.00, 'Deactive');

        // Level 10 member: Active staking $600 + Deactive staking $200
        $l10Member = $this->createMemberWithUpline('TTV_L10_', $l1Member->memberid, [10 => $leader->memberid]);
        $this->createStaking($l10Member->memberid, 800, 600.00, 'Active');
        $this->createStaking($l10Member->memberid, 300, 200.00, 'Deactive');

        // Beyond level 10 (no upline_1..10 = $leader->memberid): must NOT be counted
        $outsideMember = $this->createMemberWithUpline('TTV_OUT_', $l10Member->memberid, [1 => $l10Member->memberid]);
        $this->createStaking($outsideMember->memberid, 5000, 4000.00, 'Active');
        $this->createStaking($outsideMember->memberid, 5000, 4000.00, 'Deactive');

        // Achieved (Paid IB Income = $12.50; Unpaid $9.99 ignored)
        IbIncome::create([
            'memberid' => $leader->memberid,
            'level' => 1,
            'level_id' => $l1Member->memberid,
            'name' => $l1Member->name,
            'package' => 70,
            'ib_pool' => 0,
            'rate' => 2.50,
            'amount' => 12.50,
            'status' => 'Paid',
        ]);
        IbIncome::create([
            'memberid' => $leader->memberid,
            'level' => 2,
            'level_id' => $l10Member->memberid,
            'name' => $l10Member->name,
            'package' => 70,
            'ib_pool' => 0,
            'rate' => 2.50,
            'amount' => 9.99,
            'status' => 'Unpaid',
        ]);

        // At 2.50% rate:
        // Active (Eligible) = (1000 + 600) * 2.50 / 100 = 40.00
        // Matured (Deactive) = (400 + 200) * 2.50 / 100 = 15.00
        // Total = 40.00 + 15.00 = 55.00
        // Achieved = 12.50
        $this->assertEquals(55.00, totalCombinedTeamTradingVolume($leader->memberid));
        $this->assertEquals(12.50, totalAchievedTeamTradingVolume($leader->memberid));
        $this->assertEquals(15.00, totalMaturedTeamTradingVolume($leader->memberid));
        $this->assertEquals(40.00, totalEligibleTeamTradingVolume($leader->memberid));

        // Verify dashboard displays all 4 cards when IB Status is Active
        $response = $this->withSession(['MEMBER_ID' => $leader->memberid, 'country' => 'India'])
            ->get('/member/dashboard');

        $response->assertStatus(200);
        $response->assertSeeInOrder([
            'Total Team Trading Volume',
            'Total Trading Volume',
            'Eligible Trading Volume',
            'Matured Trading Volume',
            'Achieved Trading Volume',
        ]);
        $response->assertSee('Active + Deactive 10-level trading volume');
        $response->assertSee('Active 10-level trading volume');
        $response->assertSee('Deactive 10-level trading volume');
        $response->assertDontSee('10-level staking volume');
        $response->assertSee('55.00');
        $response->assertSee('12.50');
        $response->assertSee('15.00');
        $response->assertSee('40.00');
        $response->assertSee('IB Status: Active');
        $response->assertSee(url('member/income/ib-income'), false);
        $response->assertDontSee('Rate: 2.50%');
        $response->assertDontSee('2.50% rate');

        // When leader's ib_status is Deactive: dashboard hides Total Team Trading Volume & IB Income sidebar link
        $leader->ib_status = 'Deactive';
        $leader->save();

        $this->assertEquals(0.00, totalEligibleTeamTradingVolume($leader->memberid));
        $this->assertEquals(55.00, totalCombinedTeamTradingVolume($leader->memberid));
        $this->assertEquals(12.50, totalAchievedTeamTradingVolume($leader->memberid));
        $this->assertEquals(15.00, totalMaturedTeamTradingVolume($leader->memberid));

        $deactiveIbResponse = $this->withSession(['MEMBER_ID' => $leader->memberid, 'country' => 'India'])
            ->get('/member/dashboard');

        $deactiveIbResponse->assertStatus(200);
        $deactiveIbResponse->assertDontSee('Total Team Trading Volume');
        $deactiveIbResponse->assertDontSee('Eligible Trading Volume');
        $deactiveIbResponse->assertDontSee('Matured Trading Volume');
        $deactiveIbResponse->assertDontSee(url('member/income/ib-income'), false);
    }
}
