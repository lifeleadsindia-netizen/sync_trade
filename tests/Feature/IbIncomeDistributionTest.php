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

    public function test_ib_income_distributes_5_percent_using_dynamic_ib_rates_across_10_levels(): void
    {
        $levelRates = [
            1 => 20.00, // 20% of $50 = $10.00
            2 => 15.00, // 15% of $50 = $7.50
            3 => 15.00, // skipped because Level 3 ib_status = Deactive
            4 => 10.00, // 10% of $50 = $5.00
            5 => 10.00,
            6 => 10.00,
            7 => 5.00,  // 5% of $50 = $2.50
            8 => 5.00,
            9 => 5.00,
            10 => 5.00,
        ];

        $ibSetting = IbRate::getActiveSetting();
        foreach ($levelRates as $lvl => $rate) {
            $ibSetting->{"level_{$lvl}"} = $rate;
        }
        $ibSetting->save();

        // Build 11-level upline chain: L11 -> L10 -> ... -> L1 -> Investor
        $sponsors = [];
        $prevSponsorId = 'Root';
        for ($lvl = 11; $lvl >= 1; $lvl--) {
            $ibStatus = ($lvl === 3) ? 'Deactive' : 'Active';
            $m = $this->createMember("IBL{$lvl}_", $prevSponsorId, 'Active', $ibStatus);
            $sponsors[$lvl] = $m;
            $prevSponsorId = $m->memberid;
        }

        $investor = $this->createMember('IBINV_', $sponsors[1]->memberid);

        // 1. Deactive package with default ib_status = 0 -> $1000 * 5% = $50 pool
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

        // Levels 1..10 (except Level 3 where ib_status=Deactive) receive exact ib_rates % of $50
        for ($lvl = 1; $lvl <= 10; $lvl++) {
            $expected = ($lvl === 3) ? 0.00 : round((50.00 * $levelRates[$lvl]) / 100, 4);
            $this->assertEquals($expected, (float) $sponsors[$lvl]->fresh()->wallet, "Level {$lvl} wallet mismatch");
        }

        // Level 11 must receive nothing
        $this->assertEquals(0.00, (float) $sponsors[11]->fresh()->wallet);

        // Wallet transfer recorded for IB Income
        $this->assertDatabaseHas('wallet_transfers', [
            'memberid' => $sponsors[1]->memberid,
            'walletType' => 'IB Income',
            'debit' => 10.00,
        ]);
        $this->assertDatabaseHas('wallet_transfers', [
            'memberid' => $sponsors[2]->memberid,
            'walletType' => 'IB Income',
            'debit' => 7.50,
        ]);

        // IB Income rows created in ib_incomes table for distributed levels (excluding Deactive Level 3)
        for ($lvl = 1; $lvl <= 10; $lvl++) {
            if ($lvl === 3) {
                $this->assertDatabaseMissing('ib_incomes', [
                    'staking_id' => $deactivePackage->id,
                    'memberid' => $sponsors[$lvl]->memberid,
                    'level' => $lvl,
                ]);
            } else {
                $expected = round((50.00 * $levelRates[$lvl]) / 100, 4);
                $this->assertDatabaseHas('ib_incomes', [
                    'staking_id' => $deactivePackage->id,
                    'memberid' => $sponsors[$lvl]->memberid,
                    'level' => $lvl,
                    'level_id' => $investor->memberid,
                    'name' => $investor->name,
                    'package' => 1000.00,
                    'ib_pool' => 50.00,
                    'rate' => $levelRates[$lvl],
                    'amount' => $expected,
                    'status' => 'Paid',
                ]);
            }
        }
        $this->assertDatabaseMissing('ib_incomes', [
            'staking_id' => $deactivePackage->id,
            'memberid' => $sponsors[11]->memberid,
        ]);

        // Deactive package ib_status becomes 1; Active package stays 0
        $this->assertEquals(1, (int) $deactivePackage->fresh()->ib_status);
        $this->assertEquals(0, (int) $activePackage->fresh()->ib_status);

        // Running ibIncome() again must not double-credit or duplicate ib_incomes rows
        $controller->ibIncome();
        $this->assertEquals(10.00, (float) $sponsors[1]->fresh()->wallet);
        $this->assertEquals(9, IbIncome::where('staking_id', $deactivePackage->id)->count());
    }

    public function test_ib_income_command_and_admin_member_pages_work(): void
    {
        $ibSetting = IbRate::getActiveSetting();
        $ibSetting->level_1 = 40.00;
        for ($i = 2; $i <= 10; $i++) {
            $ibSetting->{"level_{$i}"} = 0.00;
        }
        $ibSetting->save();

        $sponsor = $this->createMember('IBCMD_SP_', 'Root', 'Active', 'Active');
        $investor = $this->createMember('IBCMD_IN_', $sponsor->memberid, 'Active', 'Active');

        $deactivePackage = StakingDetail::create([
            'memberid' => $investor->memberid,
            'invest_date' => now(),
            'invest_amount' => 200.00, // 5% pool = $10, 40% level_1 = $4.00
            'package' => 'Package1',
            'trade_percentage' => 70,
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
            'package' => 200.00,
            'ib_pool' => 10.00,
            'rate' => 40.00,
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

        // Member views their own IB Income page and sidebar link
        $memberResponse = $this->withSession(['MEMBER_ID' => $sponsor->memberid, 'country' => 'India'])
            ->get('/member/income/ib-income');
        $memberResponse->assertOk();
        $memberResponse->assertSee('IB Income');
        $memberResponse->assertSee($sponsor->memberid);
        $memberResponse->assertSee($investor->memberid);
        $memberResponse->assertSee('40.00%');
    }
}
