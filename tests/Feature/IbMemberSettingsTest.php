<?php

namespace Tests\Feature;

use App\Models\AdminSettingLog;
use App\Models\DirectIncome;
use App\Models\IbRate;
use App\Models\ImportFund;
use App\Models\LevelIncome;
use App\Models\MemberDetail;
use App\Models\PackageDistribution;
use App\Models\StakingDetail;
use App\Models\WalletTransfer;
use App\Models\WithdrawalRequest;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IbMemberSettingsTest extends TestCase
{
    private string $sponsorId;

    private string $memberId;

    private string $tempMemberId;

    private ?string $originalDistributionStatus = null;

    private ?float $originalWithdrawalCharge = null;

    private ?float $originalTradingWithdrawalCharge = null;

    /** @var array<string, float>|null */
    private ?array $originalIbRates = null;

    private int $maxLogIdBeforeTest = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);

        $dist = DB::table('package_distributions')->where('id', 1)->first();
        $this->originalDistributionStatus = $dist->status ?? null;
        $this->originalWithdrawalCharge = isset($dist->withdrawal_charge) ? (float) $dist->withdrawal_charge : null;
        $this->originalTradingWithdrawalCharge = isset($dist->trading_withdrawal_charge) ? (float) $dist->trading_withdrawal_charge : null;

        $ibRow = DB::table('ib_rates')->where('id', 1)->first();
        if ($ibRow) {
            $this->originalIbRates = [];
            for ($i = 1; $i <= 10; $i++) {
                $this->originalIbRates["level_{$i}"] = (float) $ibRow->{"level_{$i}"};
            }
        }

        $this->maxLogIdBeforeTest = (int) (AdminSettingLog::max('id') ?? 0);

        $suffix = (string) rand(10000, 99999);
        $this->sponsorId = 'IBSPON'.$suffix;
        $this->memberId = 'IBMEM'.$suffix;
        $this->tempMemberId = 'IBTEMP'.$suffix;

        MemberDetail::create([
            'memberid' => $this->sponsorId,
            'sponsorid' => 'Root',
            'name' => 'IB Sponsor',
            'mobile' => '99'.rand(10000000, 99999999),
            'email' => 'ibspon'.$suffix.'@test.com',
            'password' => bcrypt('password123'),
            'status' => 'Active',
        ]);

        MemberDetail::create([
            'memberid' => $this->memberId,
            'sponsorid' => $this->sponsorId,
            'name' => 'IB Test Member',
            'mobile' => '98'.rand(10000000, 99999999),
            'email' => 'ibmem'.$suffix.'@test.com',
            'password' => bcrypt('password123'),
            'country' => 'India',
            'p2p_wallet' => 500.00,
            'wallet' => 100.00,
            'trading_wallet' => 200.00,
            'status' => 'Active',
        ]);

        MemberDetail::create([
            'memberid' => $this->tempMemberId,
            'sponsorid' => $this->sponsorId,
            'name' => 'IB Temp Member',
            'mobile' => '97'.rand(10000000, 99999999),
            'email' => 'ibtemp'.$suffix.'@test.com',
            'password' => bcrypt('password123'),
            'status' => 'Temp',
        ]);
    }

    protected function tearDown(): void
    {
        if ($this->originalDistributionStatus !== null) {
            DB::table('package_distributions')->where('id', 1)->update(['status' => $this->originalDistributionStatus]);
        }
        if ($this->originalWithdrawalCharge !== null) {
            DB::table('package_distributions')->where('id', 1)->update(['withdrawal_charge' => $this->originalWithdrawalCharge]);
        }
        if ($this->originalTradingWithdrawalCharge !== null) {
            DB::table('package_distributions')->where('id', 1)->update(['trading_withdrawal_charge' => $this->originalTradingWithdrawalCharge]);
        }
        if ($this->originalIbRates !== null) {
            DB::table('ib_rates')->where('id', 1)->update($this->originalIbRates);
        }
        AdminSettingLog::where('id', '>', $this->maxLogIdBeforeTest)->delete();

        ImportFund::where('memberid', $this->memberId)->delete();
        StakingDetail::where('memberid', $this->memberId)->delete();
        WithdrawalRequest::where('memberid', $this->memberId)->delete();
        WalletTransfer::whereIn('memberid', [$this->memberId, $this->sponsorId])->delete();
        DirectIncome::where('memberid', $this->memberId)->delete();
        LevelIncome::where('memberid', $this->memberId)->delete();
        MemberDetail::whereIn('memberid', [$this->memberId, $this->tempMemberId, $this->sponsorId])->delete();

        parent::tearDown();
    }

    public function test_guest_cannot_access_ib_member_settings_or_toggle_status(): void
    {
        $member = MemberDetail::where('memberid', $this->memberId)->firstOrFail();

        $this->get('/hdgteyusjasget/ib/member-settings')
            ->assertRedirect('/hdgteyusjasget');

        $this->post('/hdgteyusjasget/ib/member-settings/toggle-status', [
            'id' => $member->id,
            'field' => 'deposit_status',
        ])->assertRedirect('/hdgteyusjasget');

        $this->post('/hdgteyusjasget/ib/member-settings/bulk-status', [
            'field' => 'deposit_status',
            'status' => 'Deactive',
        ])->assertRedirect('/hdgteyusjasget');
    }

    public function test_admin_sidebar_and_member_settings_page_display_only_active_members_and_columns(): void
    {
        $member = MemberDetail::where('memberid', $this->memberId)->firstOrFail();
        $tempMember = MemberDetail::where('memberid', $this->tempMemberId)->firstOrFail();

        $response = $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->get('/hdgteyusjasget/ib/member-settings');

        $response->assertStatus(200);
        $response->assertSee('Plan &amp; Income', false);
        $response->assertSee('Member Settings');
        $response->assertSee($member->memberid);
        $response->assertSee($member->name);
        $response->assertDontSee($tempMember->memberid);
        $response->assertSee('<th class="ib-col-nowrap">ID</th>', false);
        $response->assertSee('<th class="ib-col-nowrap">Member ID</th>', false);
        $response->assertSee('<th>Name</th>', false);
        $response->assertSee('<span class="ib-th-title">IB Status</span>', false);
        $response->assertSee('<span class="ib-th-title">Deposit Status</span>', false);
        $response->assertSee('<span class="ib-th-title">Withdrawal Status</span>', false);
        $response->assertSee('<span class="ib-th-title">Package Status</span>', false);
        $response->assertSee('All Active');
        $response->assertSee('All Deactive');
        $response->assertSee('data-field="deposit_status"', false);
        $response->assertSee('data-field="withdrawal_status"', false);
        $response->assertSee('data-field="package_status"', false);
        $response->assertDontSee('class="ib-bulk-btn ib-bulk-active" data-field="ib_status"', false);
        $this->assertEquals('Deactive', $member->ib_status);
        $this->assertEquals('Active', $member->deposit_status);
        $this->assertEquals('Active', $member->package_status);
        $this->assertEquals('Active', $member->withdrawal_status);
    }

    public function test_member_settings_lists_newest_members_first_with_serial_numbers(): void
    {
        MemberDetail::where('memberid', $this->sponsorId)->update(['created_at' => now()->addYears(2)]);
        MemberDetail::where('memberid', $this->memberId)->update(['created_at' => now()->addYear()]);

        $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->get('/hdgteyusjasget/ib/member-settings')
            ->assertOk()
            ->assertSee('data-order=\'[[0, "asc"]]\'', false)
            ->assertSeeInOrder([
                '<td class="ib-col-nowrap">1</td>', $this->sponsorId,
                '<td class="ib-col-nowrap">2</td>', $this->memberId,
                '<td class="ib-col-nowrap">3</td>',
            ], false);
    }

    public function test_admin_can_toggle_all_four_member_status_columns_between_active_and_deactive(): void
    {
        $member = MemberDetail::where('memberid', $this->memberId)->firstOrFail();
        $member->ib_rate = 5;
        $member->save();

        foreach (['ib_status', 'deposit_status', 'package_status', 'withdrawal_status'] as $field) {
            $initialStatus = $member->fresh()->{$field} ?? 'Active';
            $firstExpected = $initialStatus === 'Active' ? 'Deactive' : 'Active';
            $secondExpected = $initialStatus;

            $firstResponse = $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
                ->postJson(route('admin.ib.toggleMemberStatus'), [
                    'id' => $member->id,
                    'field' => $field,
                ]);

            $firstResponse->assertStatus(200)
                ->assertJson([
                    'status' => true,
                    'field' => $field,
                    'new_status' => $firstExpected,
                ]);

            $this->assertEquals($firstExpected, $member->fresh()->{$field});

            $secondResponse = $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
                ->postJson(route('admin.ib.toggleMemberStatus'), [
                    'id' => $member->id,
                    'field' => $field,
                ]);

            $secondResponse->assertStatus(200)
                ->assertJson([
                    'status' => true,
                    'field' => $field,
                    'new_status' => $secondExpected,
                ]);

            $this->assertEquals($secondExpected, $member->fresh()->{$field});
        }
    }

    public function test_invalid_field_is_rejected_by_toggle_endpoint(): void
    {
        $member = MemberDetail::where('memberid', $this->memberId)->firstOrFail();

        $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->postJson(route('admin.ib.toggleMemberStatus'), [
                'id' => $member->id,
                'field' => 'wallet',
            ])
            ->assertStatus(422);
    }

    public function test_deactive_deposit_status_disables_button_and_blocks_deposit(): void
    {
        $member = MemberDetail::where('memberid', $this->memberId)->firstOrFail();
        $member->deposit_status = 'Deactive';
        $member->save();

        $pageResponse = $this->withSession(['MEMBER_ID' => $this->memberId, 'country' => 'India'])
            ->get('/member/fund/deposit-fund');

        $pageResponse->assertStatus(200);
        $pageResponse->assertSee('Deposit is currently deactivated for your account.');
        $this->assertMatchesRegularExpression('/<button[^>]*class="btn dep-btn"[^>]*disabled/s', $pageResponse->getContent());

        $postResponse = $this->withSession(['MEMBER_ID' => $this->memberId])
            ->postJson(route('addFund'), [
                'memberid' => $this->memberId,
                'amount' => 100,
                'txnid' => '0x_ib_blocked_deposit_'.rand(1000, 9999),
            ]);

        $postResponse->assertStatus(403)
            ->assertJson(['status' => false]);

        $this->assertEquals(500.00, (float) $member->fresh()->p2p_wallet);
        $this->assertDatabaseMissing('import_funds', ['memberid' => $this->memberId]);
    }

    public function test_deactive_package_status_disables_button_and_blocks_package_creation(): void
    {
        $member = MemberDetail::where('memberid', $this->memberId)->firstOrFail();
        $member->package_status = 'Deactive';
        $member->save();

        $pageResponse = $this->withSession(['MEMBER_ID' => $this->memberId, 'country' => 'India'])
            ->get('/member/package/create');

        $pageResponse->assertStatus(200);
        $pageResponse->assertSee('Package creation is currently deactivated for your account.');
        $this->assertMatchesRegularExpression('/<button[^>]*id="submitStakingBtn"[^>]*disabled/s', $pageResponse->getContent());

        $postResponse = $this->withSession(['MEMBER_ID' => $this->memberId])
            ->post(route('createInvestment'), [
                'memberid' => $this->memberId,
                'package' => 'Package1',
                'amount' => 100,
            ]);

        $postResponse->assertRedirect();
        $postResponse->assertSessionHas('failedMsg');
        $this->assertEquals(500.00, (float) $member->fresh()->p2p_wallet);
        $this->assertDatabaseMissing('staking_details', ['memberid' => $this->memberId]);
    }

    public function test_deactive_withdrawal_status_disables_buttons_and_blocks_withdrawals(): void
    {
        DB::table('package_distributions')->where('id', 1)->update(['status' => 'on']);

        $member = MemberDetail::where('memberid', $this->memberId)->firstOrFail();
        $member->withdrawal_status = 'Deactive';
        $member->save();

        $staking = new StakingDetail;
        $staking->memberid = $this->memberId;
        $staking->invest_date = now()->subDays(100);
        $staking->invest_amount = 200;
        $staking->package = 'Package1';
        $staking->trade_percentage = 100;
        $staking->trading_wallet_amount = 200;
        $staking->txnid = 'STK/IBTEST'.rand(1000, 9999);
        $staking->order_id = 'ODIB'.rand(1000, 9999);
        $staking->installments = 0;
        $staking->status = 'Active';
        $staking->created_at = now()->subDays(100);
        $staking->updated_at = now()->subDays(100);
        $staking->save();

        // Main Wallet Withdrawal page & POST
        $mainPage = $this->withSession(['MEMBER_ID' => $this->memberId, 'country' => 'India'])
            ->get('/member/wallet/withdrawal');
        $mainPage->assertStatus(200);
        $mainPage->assertSee('Withdrawal is currently deactivated for your account.');
        $this->assertMatchesRegularExpression('/<button[^>]*withdraw_btn[^>]*disabled/s', $mainPage->getContent());

        $mainPost = $this->withSession(['MEMBER_ID' => $this->memberId])
            ->post(route('initWithdrawal'), [
                'memberid' => $this->memberId,
                'amount' => 20,
            ]);
        $mainPost->assertRedirect();
        $mainPost->assertSessionHas('failedMsg');
        $this->assertEquals(100.00, (float) $member->fresh()->wallet);

        // Trading Withdrawal page, validate & initiate POST
        $tradingPage = $this->withSession(['MEMBER_ID' => $this->memberId, 'country' => 'India'])
            ->get('/member/wallet/trading-withdrawal');
        $tradingPage->assertStatus(200);
        $tradingPage->assertSee('Withdrawal is currently deactivated for your account.');
        $this->assertStringNotContainsString('requestTradingWithdrawal('.$staking->id, $tradingPage->getContent());

        $validatePost = $this->withSession(['MEMBER_ID' => $this->memberId])
            ->postJson(route('tradingWalletValidate'), [
                'memberid' => $this->memberId,
                'withAmount' => 200,
            ]);
        $validatePost->assertStatus(200)
            ->assertJson([
                'code' => 0,
                'member_withdrawal_active' => false,
            ]);

        $tradingPost = $this->withSession(['MEMBER_ID' => $this->memberId])
            ->postJson(route('initiateTradingWithdrawal'), [
                'memberid' => $this->memberId,
                'staking_id' => $staking->id,
                'amount' => 200,
            ]);
        $tradingPost->assertStatus(403)
            ->assertJson(['code' => 0, 'status' => 'error']);

        $this->assertEquals(200.00, (float) $member->fresh()->trading_wallet);
        $this->assertDatabaseMissing('withdrawal_requests', ['memberid' => $this->memberId]);
    }

    public function test_guest_cannot_access_or_update_withdrawal_settings(): void
    {
        $this->get('/hdgteyusjasget/ib/withdrawal-settings')
            ->assertRedirect('/hdgteyusjasget');

        $this->post('/hdgteyusjasget/ib/withdrawal-settings', [
            'withdrawal_charge' => 10,
        ])->assertRedirect('/hdgteyusjasget');
    }

    public function test_admin_can_view_and_update_dynamic_withdrawal_charge(): void
    {
        $page = $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->get('/hdgteyusjasget/ib/withdrawal-settings');

        $page->assertStatus(200);
        $page->assertSee('Plan &amp; Income', false);
        $page->assertSee('Member Settings');
        $page->assertSee('Withdrawal Setting');
        $page->assertSee('Main / Income Wallet Withdrawal Charges (%)');
        $page->assertSee('Trading Wallet Withdrawal Charges (%)');

        $invalid = $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->post(route('admin.ib.saveWithdrawalSettings'), [
                'withdrawal_charge' => 150,
                'trading_withdrawal_charge' => -5,
            ]);
        $invalid->assertSessionHasErrors(['withdrawal_charge', 'trading_withdrawal_charge']);

        $save = $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->post(route('admin.ib.saveWithdrawalSettings'), [
                'withdrawal_charge' => 12.5,
                'trading_withdrawal_charge' => 7.5,
            ]);
        $save->assertRedirect(route('admin.ib.withdrawalSettings'));
        $save->assertSessionHas('successMsg');

        $this->assertEquals(12.5, PackageDistribution::getWithdrawalChargePercent());
        $this->assertEquals(7.5, PackageDistribution::getTradingWithdrawalChargePercent());
        $this->assertDatabaseHas('admin_setting_logs', [
            'table_name' => 'package_distributions',
            'field_name' => 'withdrawal_charge',
            'new_value' => '12.5',
        ]);
        $this->assertDatabaseHas('admin_setting_logs', [
            'table_name' => 'package_distributions',
            'field_name' => 'trading_withdrawal_charge',
            'new_value' => '7.5',
        ]);
    }

    public function test_dynamic_withdrawal_charge_is_applied_to_main_and_trading_withdrawals(): void
    {
        DB::table('package_distributions')->where('id', 1)->update(['status' => 'on']);

        // Admin sets Main Wallet charge to 15% and Trading Wallet charge to 5%
        $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->post(route('admin.ib.saveWithdrawalSettings'), [
                'withdrawal_charge' => 15,
                'trading_withdrawal_charge' => 5,
            ])->assertRedirect(route('admin.ib.withdrawalSettings'));

        $mainPage = $this->withSession(['MEMBER_ID' => $this->memberId, 'country' => 'India'])
            ->get('/member/wallet/withdrawal');
        $mainPage->assertStatus(200);
        $mainPage->assertSee('15.00%');

        $this->withSession(['MEMBER_ID' => $this->memberId])
            ->post(route('initWithdrawal'), [
                'memberid' => $this->memberId,
                'amount' => 100,
            ])
            ->assertRedirect()
            ->assertSessionHas('successMsg');

        $this->assertDatabaseHas('withdrawal_requests', [
            'memberid' => $this->memberId,
            'gross_amount' => 100.00,
            'service_charge' => 15.00,
            'net_amount' => 85.00,
        ]);

        // Verify Trading Wallet page displays 5.00% and applies 5% independently from Main Wallet's 15%
        $tradingPage = $this->withSession(['MEMBER_ID' => $this->memberId, 'country' => 'India'])
            ->get('/member/wallet/trading-withdrawal');
        $tradingPage->assertStatus(200);
        $tradingPage->assertSee('Trading Withdrawal Charges:');
        $tradingPage->assertSee('5.00%');

        $unlockAgeDays = PackageDistribution::getDefaultLockDays() + 10;
        $staking = new StakingDetail;
        $staking->memberid = $this->memberId;
        $staking->invest_date = now()->subDays($unlockAgeDays);
        $staking->invest_amount = 200;
        $staking->package = 'Package1';
        $staking->trade_percentage = 100;
        $staking->trading_wallet_amount = 200;
        $staking->txnid = 'STK/IBCHG'.rand(1000, 9999);
        $staking->order_id = 'ODCHG'.rand(1000, 9999);
        $staking->installments = 0;
        $staking->status = 'Active';
        $staking->created_at = now()->subDays($unlockAgeDays);
        $staking->updated_at = now()->subDays($unlockAgeDays);
        $staking->save();

        $this->withSession(['MEMBER_ID' => $this->memberId])
            ->postJson(route('initiateTradingWithdrawal'), [
                'memberid' => $this->memberId,
                'staking_id' => $staking->id,
                'amount' => 200,
            ])
            ->assertStatus(200)
            ->assertJson(['code' => 1, 'status' => 'success']);

        $this->assertDatabaseHas('withdrawal_requests', [
            'memberid' => $this->memberId,
            'type' => 'Trading Withdrawal',
            'gross_amount' => 200.00,
            'service_charge' => 10.00,
            'net_amount' => 190.00,
        ]);
    }

    public function test_guest_cannot_access_or_update_ib_income_settings(): void
    {
        $this->get('/hdgteyusjasget/ib/income-settings')
            ->assertRedirect('/hdgteyusjasget');

        $this->post('/hdgteyusjasget/ib/income-settings', [
            'level_rate' => 5,
        ])->assertRedirect('/hdgteyusjasget');
    }

    public function test_admin_can_view_and_update_ib_income_settings_for_10_levels(): void
    {
        $page = $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->get('/hdgteyusjasget/ib/income-settings');

        $page->assertStatus(200);
        $page->assertSee('Plan &amp; Income', false);
        $page->assertSee('IB Income Settings');
        $page->assertSee('Level Rate (%)');
        $page->assertSee('name="level_rate"', false);
        $page->assertSee('All 10 Levels');

        // Validation check: > 100 should fail
        $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->post(route('admin.ib.saveIncomeSettings'), [
                'level_rate' => 120,
            ])
            ->assertSessionHasErrors(['level_rate']);

        $save = $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->post(route('admin.ib.saveIncomeSettings'), [
                'level_rate' => 2.5,
            ]);

        $save->assertRedirect(route('admin.ib.incomeSettings'));
        $save->assertSessionHas('successMsg');

        $expectedRow = [];
        for ($i = 1; $i <= 10; $i++) {
            $expectedRow["level_{$i}"] = 2.5;
        }
        $this->assertDatabaseHas('ib_rates', $expectedRow);

        $this->assertEquals(2.5, IbRate::getCommonLevelRate());
        $rates = IbRate::getLevelRates();
        for ($i = 1; $i <= 10; $i++) {
            $this->assertEquals(2.5, $rates[$i]);
        }

        $this->assertDatabaseHas('admin_setting_logs', [
            'table_name' => 'ib_rates',
            'field_name' => 'level_rate',
            'new_value' => '2.5',
        ]);
    }

    public function test_member_dashboard_hides_commented_promotion_airdrop_items(): void
    {
        $response = $this->withSession(['MEMBER_ID' => $this->memberId, 'country' => 'India'])
            ->get('/member/dashboard');

        $response->assertStatus(200);
        $response->assertSee('PROMOTION');
        $response->assertSee('Airdrop History');
        $response->assertSee('Total PEPE Earned');
        $response->assertSee('Current Wallet');
        $response->assertDontSee('Tokens Per WhatsApp Message');
        $response->assertDontSee("Today's Share");
        $response->assertDontSee('Rule 1: Messages');
        $response->assertDontSee('Rule 2: Direct Reg');
        $response->assertDontSee('Rule 3: Direct Act');
    }

    public function test_admin_can_bulk_update_deposit_withdrawal_and_package_status_excluding_ib_status(): void
    {
        // Reject ib_status and invalid fields/statuses on bulk endpoint
        $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->postJson(route('admin.ib.bulkMemberStatus'), [
                'field' => 'ib_status',
                'status' => 'Deactive',
            ])
            ->assertStatus(422);

        $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->postJson(route('admin.ib.bulkMemberStatus'), [
                'field' => 'deposit_status',
                'status' => 'Invalid',
            ])
            ->assertStatus(422);

        $snapshot = DB::table('member_details')
            ->select('id', 'deposit_status', 'withdrawal_status', 'package_status')
            ->get();

        try {
            foreach (['deposit_status', 'withdrawal_status', 'package_status'] as $field) {
                $deactResponse = $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
                    ->postJson(route('admin.ib.bulkMemberStatus'), [
                        'field' => $field,
                        'status' => 'Deactive',
                    ]);

                $deactResponse->assertStatus(200)
                    ->assertJson([
                        'status' => true,
                        'field' => $field,
                        'new_status' => 'Deactive',
                    ]);

                $this->assertEquals(0, MemberDetail::where($field, '!=', 'Deactive')->count());
                $this->assertEquals('Deactive', MemberDetail::where('memberid', $this->memberId)->value($field));
                $this->assertEquals('Deactive', MemberDetail::where('memberid', $this->tempMemberId)->value($field));

                $actResponse = $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
                    ->postJson(route('admin.ib.bulkMemberStatus'), [
                        'field' => $field,
                        'status' => 'Active',
                    ]);

                $actResponse->assertStatus(200)
                    ->assertJson([
                        'status' => true,
                        'field' => $field,
                        'new_status' => 'Active',
                    ]);

                $this->assertEquals(0, MemberDetail::where($field, '!=', 'Active')->count());
            }
        } finally {
            foreach (['deposit_status', 'withdrawal_status', 'package_status'] as $field) {
                $activeIds = $snapshot->filter(fn ($row) => ($row->{$field} ?? 'Active') === 'Active')->pluck('id')->all();
                $deactiveIds = $snapshot->filter(fn ($row) => ($row->{$field} ?? 'Active') === 'Deactive')->pluck('id')->all();
                if (! empty($activeIds)) {
                    DB::table('member_details')->whereIn('id', $activeIds)->update([$field => 'Active']);
                }
                if (! empty($deactiveIds)) {
                    DB::table('member_details')->whereIn('id', $deactiveIds)->update([$field => 'Deactive']);
                }
            }
        }
    }

    public function test_admin_can_update_ib_rate_and_ib_status_from_member_settings_modal(): void
    {
        $member = MemberDetail::where('memberid', $this->memberId)->firstOrFail();

        $updateResponse = $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->postJson(route('admin.ib.toggleMemberStatus'), [
                'id' => $member->id,
                'field' => 'ib_status',
                'status' => 'Deactive',
                'ib_rate' => 5,
            ]);

        $updateResponse->assertStatus(200)
            ->assertJson([
                'status' => true,
                'id' => $member->id,
                'field' => 'ib_status',
                'new_status' => 'Deactive',
                'ib_rate' => '5.0000',
            ]);

        $member->refresh();
        $this->assertSame('Deactive', $member->ib_status);
        $this->assertEquals(5.0, (float) $member->ib_rate);

        $page = $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->get(route('admin.ib.memberSettings', ['member_id' => $this->memberId]));

        $page->assertStatus(200);
        $page->assertSee('IB Rate');
        $page->assertSee('5.00%');
        $page->assertSee('id="ibRateStatusModal"', false);
        $page->assertSee('data-ib-rate="5.0000"', false);
    }

    public function test_ib_status_cannot_be_activated_when_ib_rate_is_zero_or_less(): void
    {
        $member = MemberDetail::where('memberid', $this->memberId)->firstOrFail();
        $member->ib_status = 'Deactive';
        $member->ib_rate = 0;
        $member->save();

        $response = $this->withSession(['ADMIN_LOGIN' => true, 'ADMIN_ID' => 1])
            ->postJson(route('admin.ib.toggleMemberStatus'), [
                'id' => $member->id,
                'field' => 'ib_status',
                'status' => 'Active',
                'ib_rate' => 0,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'status' => false,
                'message' => 'IB Rate must be greater than 0 to set IB Status Active.',
            ]);

        $this->assertSame('Deactive', $member->fresh()->ib_status);
    }
}
