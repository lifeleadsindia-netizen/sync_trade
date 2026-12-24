<?php

namespace Tests\Feature;

use App\Http\Controllers\TempController;
use App\Models\IbIncome;
use App\Models\IbRate;
use App\Models\MemberDetail;
use App\Models\StakingDetail;
use App\Models\WalletTransfer;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IbIncomeDistributionTest extends TestCase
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
            WalletTransfer::whereIn('memberid', $this->createdMemberIds)->delete();
            MemberDetail::whereIn('memberid', $this->createdMemberIds)->delete();
        }

        parent::tearDown();
    }

    private function createMember(string $prefix, string $sponsorId, string $status = 'Active', string $ibStatus = 'Active'): MemberDetail
    {
        $suffix = rand(10000, 99999);
        $memberId = $prefix.$suffix;
        $this->createdMemberIds[] = $memberId;

        return MemberDetail::create([
            'memberid' => $memberId,
            'sponsorid' => $sponsorId,
            'name' => $memberId,
            'mobile' => '98'.rand(10000000, 99999999),
            'email' => strtolower($memberId).'@test.com',
            'password' => bcrypt('password123'),
            'wallet' => 0.00,
            'status' => $status,
            'ib_status' => $ibStatus,
        ]);
    }

    public function test_ib_income_distributes_directly_using_common_level_rate_across_10_active_ib_levels(): void
    {
        $commonRate = 2.00; // 2% directly on $package (trade_percentage = 70 => $1.40 per level)
        $ibSetting = IbRate::getActiveSetting();
        for ($lvl = 1; $lvl <= 10; $lvl++) {
            $ibSetting->{"level_{$lvl}"} = $commonRate;
        }
        $ibSetting->save();

        // Build 12-member upline chain: U12 -> U11 -> ... -> U1 -> Investor
        // U3 has ib_status = Deactive, so it is skipped without consuming a level:
        // Paid levels 1..10 go to U1, U2, U4..U11; U12 (11th active IB) gets 0.
        $sponsors = [];
        $prevSponsorId = 'Root';
        for ($lvl = 12; $lvl >= 1; $lvl--) {
            $ibStatus = ($lvl === 3) ? 'Deactive' : 'Active';
            $m = $this->createMember("IBL{$lvl}_", $prevSponsorId, 'Active', $ibStatus);
            $sponsors[$lvl] = $m;
            $prevSponsorId = $m->memberid;
        }

        $investor = $this->createMember('IBINV_', $sponsors[1]->memberid);

        // 1. Deactive package with default ib_status = 0 -> trade_percentage = 70 * 2% = $1.40 per active IB level
        $deactivePackage = StakingDetail::create([
            'memberid' => $investor->memberid,
            'invest_date' => now(),
            'invest_amount' => 1000.00,
            'package' => 'Package2',
            'trade_percentage' => 70,
            'trading_wallet_amount' => 700,
            'txnid' => 'STK/IBDIST'.rand(1000, 9999),
            'order_id' => 'ODIBD'.rand(1000, 9999),
            'installments' => 1,
            'status' => 'Deactive',
        ]);
        $this->createdStakingIds[] = $deactivePackage->id;
        $this->assertEquals(0, (int) $deactivePackage->fresh()->ib_status);

        // 2. Active package with ib_status = 0 -> must NOT be distributed
        $activePackage = StakingDetail::create([
            'memberid' => $investor->memberid,
            'invest_date' => now(),
            'invest_amount' => 500.00,
            'package' => 'Package1',
            'trade_percentage' => 70,
            'trading_wallet_amount' => 350,
            'txnid' => 'STK/IBACT'.rand(1000, 9999),
            'order_id' => 'ODIBA'.rand(1000, 9999),
            'installments' => 0,
            'status' => 'Active',
        ]);
        $this->createdStakingIds[] = $activePackage->id;

        $controller = new TempController;
        $controller->ibIncome();

        $expectedPerLevel = round((70.00 * $commonRate) / 100, 4); // 1.4000

        // U1, U2 get Level 1, 2; U3 is Deactive (0.00); U4..U11 get Level 3..10
        $expectedPaidLevels = [
            1 => 1,
            2 => 2,
            4 => 3,
            5 => 4,
            6 => 5,
            7 => 6,
            8 => 7,
            9 => 8,
            10 => 9,
            11 => 10,
        ];

        foreach ($expectedPaidLevels as $uplineIdx => $ibLevel) {
            $this->assertEquals($expectedPerLevel, (float) $sponsors[$uplineIdx]->fresh()->wallet, "Upline U{$uplineIdx} (Level {$ibLevel}) wallet mismatch");
            $this->assertDatabaseHas('ib_incomes', [
                'staking_id' => $deactivePackage->id,
                'memberid' => $sponsors[$uplineIdx]->memberid,
                'level' => $ibLevel,
                'level_id' => $investor->memberid,
                'name' => $investor->name,
                'package' => 70.00,
                'ib_pool' => 0.00,
                'rate' => $commonRate,
                'amount' => $expectedPerLevel,
                'status' => 'Paid',
            ]);
        }

        // U3 (ib_status = Deactive) must receive nothing
        $this->assertEquals(0.00, (float) $sponsors[3]->fresh()->wallet);
        $this->assertDatabaseMissing('ib_incomes', [
            'staking_id' => $deactivePackage->id,
            'memberid' => $sponsors[3]->memberid,
        ]);

        // U12 (11th active IB member) must receive nothing
        $this->assertEquals(0.00, (float) $sponsors[12]->fresh()->wallet);
        $this->assertDatabaseMissing('ib_incomes', [
            'staking_id' => $deactivePackage->id,
            'memberid' => $sponsors[12]->memberid,
        ]);

        // Wallet transfers recorded for paid IB levels
        $this->assertDatabaseHas('wallet_transfers', [
            'memberid' => $sponsors[1]->memberid,
            'walletType' => 'IB Income',
            'debit' => $expectedPerLevel,
        ]);
        $this->assertDatabaseHas('wallet_transfers', [
            'memberid' => $sponsors[11]->memberid,
            'walletType' => 'IB Income',
            'debit' => $expectedPerLevel,
        ]);

        // Deactive package ib_status becomes 1; Active package stays 0
        $this->assertEquals(1, (int) $deactivePackage->fresh()->ib_status);
        $this->assertEquals(0, (int) $activePackage->fresh()->ib_status);

        // Running ibIncome() again must not double-credit or duplicate ib_incomes rows
        $controller->ibIncome();
        $this->assertEquals($expectedPerLevel, (float) $sponsors[1]->fresh()->wallet);
        $this->assertEquals(10, IbIncome::where('staking_id', $deactivePackage->id)->count());
    }

    public function test_ib_income_command_and_admin_member_pages_work(): void
    {
        $ibSetting = IbRate::getActiveSetting();
        for ($i = 1; $i <= 10; $i++) {
            $ibSetting->{"level_{$i}"} = 5.00;
        }
        $ibSetting->save();

        $sponsor = $this->createMember('IBCMD_SP_', 'Root', 'Active', 'Active');
        $investor = $this->createMember('IBCMD_IN_', $sponsor->memberid, 'Active', 'Active');

        $deactivePackage = StakingDetail::create([
            'memberid' => $investor->memberid,
            'invest_date' => now(),
            'invest_amount' => 200.00,
            'package' => 'Package1',
            'trade_percentage' => 80, // 80 * 5.00% = $4.00
            'trading_wallet_amount' => 140,
            'txnid' => 'STK/IBCMD'.rand(1000, 9999),
            'order_id' => 'ODIBC'.rand(1000, 9999),
            'installments' => 1,
            'status' => 'Deactive',
        ]);
        $this->createdStakingIds[] = $deactivePackage->id;

        $this->artisan('app:ib-income')->assertExitCode(0);

        $this->assertDatabaseHas('ib_incomes', [
            'staking_id' => $deactivePackage->id,
            'memberid' => $sponsor->memberid,
            'level' => 1,
            'level_id' => $investor->memberid,
            'package' => 80.00,
            'ib_pool' => 0.00,
            'rate' => 5.00,
            'amount' => 4.00,
            'status' => 'Paid',
        ]);
        $this->assertEquals(4.00, (float) $sponsor->fresh()->wallet);
        $this->assertEquals(1, (int) $deactivePackage->fresh()->ib_status);

        // Guest cannot view admin IB Income page
        $this->get('/hdgteyusjasget/income/ib-income')->assertRedirect();

        // Admin views IB Income page and sidebar link
        $adminResponse = $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->get('/hdgteyusjasget/income/ib-income?member_id='.$sponsor->memberid);
        $adminResponse->assertOk();
        $adminResponse->assertSee('IB Income');
        $adminResponse->assertSee($sponsor->memberid);
        $adminResponse->assertSee($investor->memberid);

        // Member views their own IB Income page and sidebar link when ib_status is Active
        $memberResponse = $this->withSession(['MEMBER_ID' => $sponsor->memberid, 'country' => 'India'])
            ->get('/member/income/ib-income');
        $memberResponse->assertOk();
        $memberResponse->assertSee('IB Income');
        $memberResponse->assertSee($sponsor->memberid);
        $memberResponse->assertSee($investor->memberid);
        $memberResponse->assertSee('5.00%');

        // Member with Deactive ib_status cannot view IB Income page and gets redirected to dashboard
        $sponsor->ib_status = 'Deactive';
        $sponsor->save();

        $blockedResponse = $this->withSession(['MEMBER_ID' => $sponsor->memberid, 'country' => 'India'])
            ->get('/member/income/ib-income');
        $blockedResponse->assertRedirect('/member/dashboard');
        $blockedResponse->assertSessionHas('failedMsg');
    }
}
