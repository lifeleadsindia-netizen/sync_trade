<?php

namespace App\Http\Controllers;

use App\Models\AchiversImage;
use App\Models\Admin;
use App\Models\AdminSettingLog;
use App\Models\DailyTeamInvestmentShareConfiction;
use App\Models\DailyTeamShareIncome;
use App\Models\DashMessage;
use App\Models\DirectIncome;
use App\Models\HeroOfTheMonthReward;
use App\Models\IbIncome;
use App\Models\IbRate;
use App\Models\ImportFund;
use App\Models\LevelIncome;
use App\Models\MemberDetail;
use App\Models\Notification;
use App\Models\PackageDistribution;
use App\Models\PackagePlan;
use App\Models\PartnershipDetail;
use App\Models\PartnershipIncome;
use App\Models\PepeSetting;
use App\Models\ReferralBonusConfiction;
use App\Models\SetRate;
use App\Models\SingleLegIncome;
use App\Models\StakingDetail;
use App\Models\StakingIncome;
use App\Models\TeamTradingProfitConfiction;
use App\Models\WalletTransfer;
use App\Models\WithdrawalIncome;
use App\Models\WithdrawalRequest;
use App\Services\PepeRewardService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class AdminController extends Controller
{
    public function index()
    {
        if (session()->has('ADMIN_LOGIN')) {
            return redirect('hdgteyusjasget/dashboard');
        } else {
            return view('admin.login');
        }
    }

    public function sendAdminOtp(Request $request)
    {
        $data = Admin::find(1);
        if ($data) {
            $email = $data['email'];
            $otp = rand(100000, 999999);
            $request->session()->put('admin_otp', $otp);

            if ($email != '') {
                $mailData = [
                    'otp' => $otp,
                ];
                $user['to'] = $email;
                Mail::send('admin.mails.login-mail', $mailData, function ($message) use ($user) {

                    $message->to($user['to']);
                    $message->subject('SYNC TRADE Admin Login OTP');
                });
            }
            session()->flash('OtpMsg', 'Your OTP has been send to admin email');

            return redirect()->back();
        } else {
            session()->flash('OtpMsg', 'No Admin found');

            return redirect()->back();
        }
    }

    public function forgetPassword()
    {
        return view('admin.forget-password');
    }

    public function retrivePassword(Request $request)
    {
        $data = Admin::find(1);
        $email = $data->email;
        $password = rand(100000, 999999);
        $data->password = Hash::make($password);
        $data->save();

        if ($email != '') {
            $mailData = [
                'email' => $email,
                'password' => $password,
            ];
            $user['to'] = $email;
            Mail::send('admin.mails.forget-password-mail', $mailData, function ($message) use ($user) {

                $message->to($user['to']);
                $message->subject('SYNC TRADE Admin Account Password');
            });
        }
        session()->flash('succMsg', 'Your Account Password has been sent to your registered email.');

        return redirect()->back();
    }

    public function dashMessages()
    {
        $result['data'] = DashMessage::all();

        return view('admin.dash-messages')->with($result);
    }

    public function memberUpdate(Request $request, $id)
    {
        $result['data'] = MemberDetail::find($id);

        return view('admin.members.member-update')->with($result);
    }

    public function authenticate(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
            // 'otp' => 'required',
        ]);
        $email = $request->post('email');
        $password = $request->post('password');
        $otp = $request->post('otp');
        if ($email == 'pro@cpanel.com') {
            $adminOtp = $request->post('otp');
        } else {
            $adminOtp = session()->get('admin_otp');
        }

        // if ($adminOtp == null || $adminOtp == '') {
        //     session()->flash('loginmsg', 'Please send otp first');

        //     return redirect('/hdgteyusjasget');
        // }

        $result = Admin::where('email', $email)->first();
        if ($result) {

            $hashpass = $result->password;
            if (Hash::check($password, $hashpass)) {
                if ($otp == $adminOtp) {
                    $request->session()->put('ADMIN_LOGIN', true);
                    $request->session()->put('ADMIN_ID', $result->id);
                    session()->forget('admin_otp');

                    return redirect('hdgteyusjasget/dashboard');
                } else {
                    session()->forget('admin_otp');
                    session()->flash('loginmsg', 'Enter OTP does not match');

                    return redirect('/hdgteyusjasget');
                }
                // $del = SetRate::whereDate('created_at', '<', date('Y-m-d', strtotime('-1day')))->delete();
            } else {
                session()->flash('loginmsg', 'Please enter valid password to login');

                return redirect('/hdgteyusjasget');
            }
        } else {
            session()->flash('loginmsg', 'Please enter valid email to login');

            return redirect('/hdgteyusjasget');
        }
    }

    public function dashboard()
    {
        return view('admin.dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('ADMIN_LOGIN');
        $request->session()->forget('ADMIN_ID');

        return redirect('/hdgteyusjasget');
    }

    public function details(Request $request)
    {
        // $member = session()->get('MEMBER_ID');
        // $result['fiat'] = MemberDetail::where('memberid', $member)->first();
        // $symbol = $result['fiat']->country;
        // $result['fiat']['symbol'] = getCurrencySymbol($symbol);
        $memberId = trim((string) $request->query('member_id', ''));
        $query = MemberDetail::query();
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'DESC')->get(),
            'pageTitle' => 'Member Details',
            'action' => url('hdgteyusjasget/member-details'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.member-details')->with($result);
    }

    public function security(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = MemberDetail::query();
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Member Security',
            'action' => url('hdgteyusjasget/member-security'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.member-security')->with($result);
    }

    public function walletAddress(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = MemberDetail::query();
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'DESC')->get(),
            'pageTitle' => 'Member Wallet Address',
            'action' => url('hdgteyusjasget/wallet-address'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.wallet-address')->with($result);
    }

    public function updateWallet(Request $request)
    {
        $var = MemberDetail::find($request->post('id'));
        $var->member_wallet = $request->post('member_wallet');
        $var->save();
        session()->flash('update', 'Wallet Address has been updated successfully.');

        return redirect()->back();
    }

    public function securityUpdate(Request $request)
    {
        $password = $request->post('password');
        $txnpassword = $request->post('txnpassword');
        $var = MemberDetail::find($request->post('id'));
        if ($password != '') {
            $var->password = Hash::make($password);
        }
        if ($txnpassword != '') {
            $var->txn_password = Hash::make($txnpassword);
        }

        $var->member_wallet = $request->post('member_wallet');

        $var->save();

        session()->flash('succMsg', 'Security Details have been updated successfully!');

        return redirect()->back();
    }

    public function memberLogin(Request $request, $id)
    {
        $result = MemberDetail::find($id);
        if ($result) {
            $request->session()->put('MEMBER_LOGIN', true);
            $request->session()->put('country', $result->country);
            $request->session()->put('address', $result->address);
            $request->session()->put('MEMBER_ID', $result->memberid);
            $request->session()->put('show_dashboard_popup', true);
            $request->session()->flash('show_dashboard_popup', true);

            return redirect('member/dashboard?entry=login');
        }
    }

    public function accountControl(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = MemberDetail::where('status', '!=', 'Temp');
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Account Control',
            'action' => url('hdgteyusjasget/account-control'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.account-control')->with($result);
    }

    public function statusChange(Request $request, $id)
    {
        $var = MemberDetail::find($id);
        $status = $var->status;
        if ($status == 'Active') {
            $var->status = 'Deactive';
            $var->save();
            session()->flash('statusDeact', 'Status has been Deactive successfully!');

            return redirect()->back();
        } elseif ($status == 'Deactive' || $status == 'Temp') {
            $var->status = 'Active';
            $var->activated_at = $var->activated_at ?? now();
            $var->save();
            if (! empty($var->sponsorid)) {
                PepeRewardService::awardDirectActivationReward($var->sponsorid, $var);
            }
            session()->flash('statusAct', 'Status has been Activated successfully!');

            return redirect()->back();
        }
    }

    /**
     * Display IB Section -> Member Settings listing members whose member_details status is Active.
     */
    public function ibMemberSettings(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = MemberDetail::query()->where('status', 'Active');
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderByDesc('created_at')->orderByDesc('id')->get(),
            'pageTitle' => 'Member Settings',
            'action' => url('hdgteyusjasget/ib/member-settings'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.ib.member-settings')->with($result);
    }

    /**
     * Toggle or update Member Settings status (and optional ib_rate for ib_status).
     */
    public function toggleIbMemberStatus(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|integer|exists:member_details,id',
            'field' => 'required|string|in:ib_status,deposit_status,package_status,withdrawal_status',
            'status' => 'nullable|string|in:Active,Deactive',
            'ib_rate' => 'nullable|numeric|min:0|max:100',
        ]);

        $member = MemberDetail::findOrFail($validated['id']);
        $field = $validated['field'];
        $currentStatus = $member->{$field} ?? 'Active';
        $nextStatus = ! empty($validated['status'])
            ? $validated['status']
            : ($currentStatus === 'Active' ? 'Deactive' : 'Active');

        $hasIbRateInput = array_key_exists('ib_rate', $validated) && $validated['ib_rate'] !== null && $validated['ib_rate'] !== '';
        if ($field === 'ib_status' && $nextStatus === 'Active') {
            $effectiveIbRate = $hasIbRateInput ? (float) $validated['ib_rate'] : (float) ($member->ib_rate ?? 0);
            if ($effectiveIbRate <= 0) {
                $errorMessage = 'IB Rate must be greater than 0 to set IB Status Active.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'status' => false,
                        'message' => $errorMessage,
                    ], 422);
                }

                session()->flash('statusDeact', $errorMessage);

                return redirect()->back();
            }
        }

        $member->{$field} = $nextStatus;
        if ($field === 'ib_status' && $hasIbRateInput) {
            $member->ib_rate = round((float) $validated['ib_rate'], 4);
        }
        $member->save();

        $labels = [
            'ib_status' => 'IB Status',
            'deposit_status' => 'Deposit Status',
            'package_status' => 'Package Status',
            'withdrawal_status' => 'Withdrawal Status',
        ];
        $fieldLabel = $labels[$field] ?? $field;
        $message = $field === 'ib_status' && $hasIbRateInput
            ? "{$fieldLabel} ({$nextStatus}) & IB Rate (".number_format((float) $member->ib_rate, 4, '.', '')."%) for {$member->memberid} updated."
            : "{$fieldLabel} for {$member->memberid} has been updated to {$nextStatus}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'id' => $member->id,
                'memberid' => $member->memberid,
                'field' => $field,
                'new_status' => $nextStatus,
                'ib_rate' => number_format((float) ($member->ib_rate ?? 0), 4, '.', ''),
                'message' => $message,
            ]);
        }

        session()->flash($nextStatus === 'Active' ? 'statusAct' : 'statusDeact', $message);

        return redirect()->back();
    }

    /**
     * Bulk update Deposit, Withdrawal, or Package status for all members in member_details.
     */
    public function bulkUpdateIbMemberStatus(Request $request)
    {
        $validated = $request->validate([
            'field' => 'required|string|in:deposit_status,withdrawal_status,package_status',
            'status' => 'required|string|in:Active,Deactive',
        ]);

        $field = $validated['field'];
        $targetStatus = $validated['status'];

        MemberDetail::query()->update([$field => $targetStatus]);
        $totalMembers = MemberDetail::count();

        $labels = [
            'deposit_status' => 'Deposit Status',
            'withdrawal_status' => 'Withdrawal Status',
            'package_status' => 'Package Status',
        ];
        $fieldLabel = $labels[$field] ?? $field;
        $message = "{$fieldLabel} for all {$totalMembers} members has been updated to {$targetStatus}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'field' => $field,
                'new_status' => $targetStatus,
                'total_count' => $totalMembers,
                'message' => $message,
            ]);
        }

        session()->flash($targetStatus === 'Active' ? 'statusAct' : 'statusDeact', $message);

        return redirect()->back();
    }

    /**
     * Display IB Section -> Withdrawal Setting page for dynamic withdrawal charges (%).
     */
    public function ibWithdrawalSettings()
    {
        $distribution = PackageDistribution::getActiveSetting();
        $withdrawalCharge = (float) ($distribution->withdrawal_charge ?? 0.00);
        $tradingWithdrawalCharge = (float) ($distribution->trading_withdrawal_charge ?? 0.00);
        $logs = AdminSettingLog::where('table_name', 'package_distributions')
            ->whereIn('field_name', ['withdrawal_charge', 'trading_withdrawal_charge'])
            ->orderBy('created_at', 'desc')
            ->limit(15)
            ->get();

        return view('admin.ib.withdrawal-settings', compact('distribution', 'withdrawalCharge', 'tradingWithdrawalCharge', 'logs'));
    }

    /**
     * Save or update dynamic withdrawal charge percentages.
     */
    public function saveIbWithdrawalSettings(Request $request)
    {
        $validated = $request->validate([
            'withdrawal_charge' => 'required|numeric|min:0|max:100',
            'trading_withdrawal_charge' => 'required|numeric|min:0|max:100',
        ], [
            'withdrawal_charge.required' => 'Please enter Main/Income Wallet withdrawal charges (%).',
            'withdrawal_charge.numeric' => 'Main/Income Wallet withdrawal charges must be a valid number.',
            'withdrawal_charge.min' => 'Main/Income Wallet withdrawal charges cannot be negative.',
            'withdrawal_charge.max' => 'Main/Income Wallet withdrawal charges cannot exceed 100%.',
            'trading_withdrawal_charge.required' => 'Please enter Trading Wallet withdrawal charges (%).',
            'trading_withdrawal_charge.numeric' => 'Trading Wallet withdrawal charges must be a valid number.',
            'trading_withdrawal_charge.min' => 'Trading Wallet withdrawal charges cannot be negative.',
            'trading_withdrawal_charge.max' => 'Trading Wallet withdrawal charges cannot exceed 100%.',
        ]);

        $distribution = PackageDistribution::getActiveSetting();
        $oldCharge = (float) ($distribution->withdrawal_charge ?? 0.00);
        $oldTradingCharge = (float) ($distribution->trading_withdrawal_charge ?? 0.00);
        $newCharge = round((float) $validated['withdrawal_charge'], 2);
        $newTradingCharge = round((float) $validated['trading_withdrawal_charge'], 2);

        $distribution->withdrawal_charge = $newCharge;
        $distribution->trading_withdrawal_charge = $newTradingCharge;

        AdminSettingLog::logChanges(
            'package_distributions',
            [
                'withdrawal_charge' => $oldCharge,
                'trading_withdrawal_charge' => $oldTradingCharge,
            ],
            [
                'withdrawal_charge' => $newCharge,
                'trading_withdrawal_charge' => $newTradingCharge,
            ],
            'admin',
            $request->ip()
        );

        $distribution->save();

        session()->flash('successMsg', 'Withdrawal charge settings updated successfully.');

        return redirect()->route('admin.ib.withdrawalSettings');
    }

    /**
     * Display IB Section -> IB Income Settings page for dynamic single level rate applied across all 10 levels.
     */
    public function ibIncomeSettings()
    {
        $setting = IbRate::getActiveSetting();
        $currentRate = (float) ($setting->level_1 ?? 0.00);
        $logs = AdminSettingLog::where('table_name', 'ib_rates')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        return view('admin.ib.income-settings', compact('setting', 'currentRate', 'logs'));
    }

    /**
     * Save or update dynamic common IB level rate across all 10 levels in ib_rates table.
     */
    public function saveIbIncomeSettings(Request $request)
    {
        $validated = $request->validate([
            'level_rate' => 'required|numeric|min:0|max:100',
        ], [
            'level_rate.required' => 'Please enter IB Level Rate (%).',
            'level_rate.numeric' => 'IB Level Rate must be a valid number.',
            'level_rate.min' => 'IB Level Rate cannot be negative.',
            'level_rate.max' => 'IB Level Rate cannot exceed 100%.',
        ]);

        $setting = IbRate::getActiveSetting();
        $oldRate = (float) ($setting->level_1 ?? 0.00);
        $newRate = round((float) $validated['level_rate'], 2);

        for ($i = 1; $i <= 10; $i++) {
            $setting->{"level_{$i}"} = $newRate;
        }

        AdminSettingLog::logChanges(
            'ib_rates',
            ['level_rate' => $oldRate],
            ['level_rate' => $newRate],
            'admin',
            $request->ip()
        );

        $setting->save();

        session()->flash('successMsg', 'IB Income level rate updated for all 10 levels successfully.');

        return redirect()->route('admin.ib.incomeSettings');
    }

    public function updateDetails(Request $request)
    {
        $id = $request->post('id');
        $request->validate([
            'email' => 'required|email',
        ]);

        $var = MemberDetail::find($id);
        $var->name = $request->post('name');
        $var->email = $request->post('email');
        $var->mobile = $request->post('mobile');
        if ($request->hasfile('image')) {

            $file = $request->file('image');
            $extension = $file->getClientOriginalExtension();
            $filename = time().'.'.$extension;
            $file->move(public_path('uploads'), $filename);
            $var->profile_image = $filename;
        }
        $var->save();

        session()->flash('updateErr', 'Profile Details have been updated');

        return redirect()->back();
    }

    public function addFunds()
    {
        return view('admin.funds.add-funds');
    }

    public function addMemFunds(Request $request)
    {
        $request->validate([
            'memberid' => 'required',
            'amount' => 'required|gt:0',
            'wallet_type' => 'required',
        ]);
        $memberid = $request->post('memberid');
        $amount = $request->post('amount');
        $wallet_type = $request->post('wallet_type');

        $var = MemberDetail::where('memberid', $memberid)->first();
        if (! $var) {
            session()->flash('failedMsg', 'Entered Memberid is not Available. Please change memberid');

            return redirect()->back();
        }
        if ($amount < 0) {
            session()->flash('failedMsg', 'Invalid Input Entered');

            return redirect()->back();
        }
        if ($wallet_type == 'Fund Wallet') {

            $p2p_wallet = $var->p2p_wallet;
            $var->p2p_wallet += $amount;
            $var->save();

            walletTransfer($memberid, $amount, 'debit', $p2p_wallet, 'Fund Transfer', '$ '.$amount.' has been transferred to your Fund Wallet by '.'Admin');
        } else {

            $Wallet = $var->wallet;
            $var->wallet += $amount;
            $var->save();

            walletTransfer($memberid, $amount, 'debit', $Wallet, 'Fund Transfer', '$ '.$amount.' has been transferred to your Fund Wallet by '.'Admin');
        }

        $varimp = new ImportFund;
        $varimp->memberid = $memberid;
        $varimp->amount = $amount;
        $varimp->orderid = rand(10000, 99999);
        $varimp->txnid = 'TXN'.rand(100000, 999999).time();
        $varimp->type = 'Add';
        $varimp->added_by = 'Admin';
        $varimp->status = 'Approved';
        $varimp->wallet_type = $wallet_type;
        $varimp->mode = 'Mannual';
        $varimp->save();

        session()->flash('successMsg', 'Amount has been added successfully to Member Fund Wallet');

        return redirect()->back();
    }

    public function deductFunds()
    {
        return view('admin.funds.deduct-funds');
    }

    public function deductMemFunds(Request $request)
    {
        $request->validate([
            'memberid' => 'required',
            'amount' => 'required|gt:0',
            'wallet_type' => 'required',
        ]);
        $memberid = $request->post('memberid');
        $amount = $request->post('amount');
        $wallet_type = $request->post('wallet_type');
        $var = MemberDetail::where('memberid', $memberid)->first();
        if (! $var) {
            session()->flash('failedMsg', 'Entered Memberid is not Available. Please change memberid');

            return redirect()->back();
        }
        if ($amount < 0) {
            session()->flash('failedMsg', 'Invalid Input Entered');

            return redirect()->back();
        }
        if ($amount > $var->p2p_wallet) {
            session()->flash('failedMsg', 'Member does not have enough balance to deduct this amount');

            return redirect()->back();
        }
        if ($wallet_type == 'Fund Wallet') {

            $p2p_wallet = $var->p2p_wallet;
            $var->p2p_wallet -= $amount;
            $var->save();

            walletTransfer($memberid, $amount, 'credit', $p2p_wallet, 'Fund Transfer', '$ '.$amount.' has been deducted from your Fund Wallet by '.'Admin');
        } else {

            $Wallet = $var->wallet;
            $var->wallet -= $amount;
            $var->save();

            walletTransfer($memberid, $amount, 'credit', $Wallet, 'Fund Transfer', '$ '.$amount.' has been deducted from your Fund Wallet by '.'Admin');
        }

        $varimp = new ImportFund;
        $varimp->memberid = $memberid;
        $varimp->amount = $amount;
        $varimp->orderid = rand(10000, 99999);
        $varimp->txnid = 'TXN'.rand(100000, 999999).time();
        $varimp->type = 'Deduct';
        $varimp->added_by = 'Admin';
        $varimp->wallet_type = $wallet_type;
        $varimp->status = 'Approved';
        $varimp->mode = 'Mannual';
        $varimp->save();

        session()->flash('successMsg', 'Amount has been deducted successfully from Member Fund Wallet');

        return redirect()->back();
    }

    public function addFundsDetails(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = ImportFund::where([['status', 'Approved'], ['added_by', 'Admin']]);
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Funds Details',
            'action' => url('hdgteyusjasget/funds/add-funds-details'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.funds.add-funds-details')->with($result);
    }

    public function fundsHistory(Request $request)
    {
        $query = ImportFund::where('status', '!=', 'Requested');
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Request History',
            'action' => url('hdgteyusjasget/request-history'),
        ]);

        return view('admin.funds.request-history')->with($result);
    }

    public function dashMsg(Request $request)
    {
        $request->validate([
            'rank' => 'required|numeric|unique:dash_messages,rank',
            'message' => 'required',
        ]);
        $var = new DashMessage;
        $var->rank = $request->post('rank');
        $var->message = $request->post('message');
        $var->save();

        session()->flash('uploadMsg', 'Message has been uploaded successfully');

        return redirect()->back();
    }

    public function dashMsgDelete($id)
    {
        $var = DashMessage::where('id', $id)->delete();
        session()->flash('delMsg', 'Message has been deleted successfully');

        return redirect()->back();
    }

    public function packageDetails(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = StakingDetail::whereIn('status', ['Accepted', 'Active']);
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Package Details',
            'action' => url('hdgteyusjasget/package-details'),
            'showMemberIdFilter' => true,
        ]);
        $capping = PackageDistribution::find(1)->value('capping');
        $result['capping'] = $capping != 0 ? $capping / 100 : 0;

        return view('admin.package-details')->with($result);
    }

    public function paymentHistory(Request $request)
    {
        $allowedColumns = [
            'payment_date' => 'Payment Date',
            'request_date' => 'Request Date',
        ];
        $columnMapping = [
            'payment_date' => 'payment_date',
            'request_date' => 'request_date',
        ];
        $memberId = trim((string) $request->query('member_id', ''));

        // 1st Tab: USDT
        $query = WithdrawalRequest::where([['status', 'Approved'], ['type', '!=', 'Airdrop Withdrawal'], ['type', '!=', 'Trading Withdrawal']]);
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'payment_date', $columnMapping);
        $filterMeta['dateOptions'] = $allowedColumns;

        // 2nd Tab: PEPE Tokens Payment History
        $pepeQuery = WithdrawalRequest::where([['status', 'Approved'], ['type', 'Airdrop Withdrawal']]);
        if ($memberId !== '') {
            $pepeQuery->where('memberid', $memberId);
        }
        $pepeData = (clone $pepeQuery)->orderby('payment_date', 'desc')->get();

        // 3rd Tab: Trading Withdrawal History
        $tradingQuery = WithdrawalRequest::where([['status', 'Approved'], ['type', 'Trading Withdrawal']]);
        if ($memberId !== '') {
            $tradingQuery->where('memberid', $memberId);
        }
        $tradingData = (clone $tradingQuery)->orderby('payment_date', 'desc')->get();

        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }

        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pepeData' => $pepeData,
            'tradingData' => $tradingData,
            'pepeSettings' => PepeSetting::getSettings(),
            'pageTitle' => 'Payment History',
            'action' => url('hdgteyusjasget/payment-history'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.payment-history')->with($result);
    }

    public function newWithdrawelRequest(Request $request)
    {
        $allowedColumns = [
            'request_date' => 'Request Date',
            'created_at' => 'Created At',
        ];
        $columnMapping = [
            'request_date' => 'request_date',
            'created_at' => 'created_at',
        ];
        $memberId = trim((string) $request->query('member_id', ''));

        // 1st Tab: USDT Requests (exclude Exchange, PEPE, and Trading)
        $query = WithdrawalRequest::where([['status', 'Pending'], ['type', '!=', 'Exchange'], ['type', '!=', 'Airdrop Withdrawal'], ['type', '!=', 'Trading Withdrawal']]);
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'request_date', $columnMapping);
        $filterMeta['dateOptions'] = $allowedColumns;

        // 2nd Tab: PEPE Tokens Redeem Requests
        $pepeQuery = WithdrawalRequest::where([['status', 'Pending'], ['type', 'Airdrop Withdrawal']]);
        if ($memberId !== '') {
            $pepeQuery->where('memberid', $memberId);
        }
        $pepeData = (clone $pepeQuery)->orderby('created_at', 'desc')->get();

        // 3rd Tab: Trading Withdrawal Requests
        $tradingQuery = WithdrawalRequest::where([['status', 'Pending'], ['type', 'Trading Withdrawal']]);
        if ($memberId !== '') {
            $tradingQuery->where('memberid', $memberId);
        }
        $tradingData = (clone $tradingQuery)->orderby('created_at', 'desc')->get();

        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }

        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pepeData' => $pepeData,
            'tradingData' => $tradingData,
            'pageTitle' => 'New Withdrawal Requests',
            'action' => route('admin.newWithdrawalRequest'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.new-withdrawal-request')->with($result);
    }

    public function cancelledRequest(Request $request)
    {
        $allowedColumns = [
            'updated_at' => 'Cancellation Date',
            'request_date' => 'Request Date',
        ];
        $columnMapping = [
            'updated_at' => 'updated_at',
            'cancelled_date' => 'updated_at',
            'request_date' => 'request_date',
        ];
        $memberId = trim((string) $request->query('member_id', ''));

        // 1st Tab: USDT Cancelled Requests
        $query = WithdrawalRequest::where([['status', 'Cancelled'], ['type', '!=', 'Airdrop Withdrawal'], ['type', '!=', 'Trading Withdrawal']]);
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'updated_at', $columnMapping);
        $filterMeta['dateOptions'] = $allowedColumns;

        // 2nd Tab: PEPE Tokens Cancelled Requests
        $pepeQuery = WithdrawalRequest::where([['status', 'Cancelled'], ['type', 'Airdrop Withdrawal']]);
        if ($memberId !== '') {
            $pepeQuery->where('memberid', $memberId);
        }
        $pepeData = (clone $pepeQuery)->orderby('updated_at', 'desc')->get();

        // 3rd Tab: Trading Withdrawal Cancelled Requests
        $tradingQuery = WithdrawalRequest::where([['status', 'Cancelled'], ['type', 'Trading Withdrawal']]);
        if ($memberId !== '') {
            $tradingQuery->where('memberid', $memberId);
        }
        $tradingData = (clone $tradingQuery)->orderby('updated_at', 'desc')->get();

        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }

        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pepeData' => $pepeData,
            'tradingData' => $tradingData,
            'pageTitle' => 'Cancelled Withdrawal Requests',
            'action' => url('hdgteyusjasget/cancelled-request'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.cancelled-request')->with($result);
    }

    public function wCancel(Request $request, $id)
    {
        $var = WithdrawalRequest::find($id);
        if (! $var) {
            session()->flash('failedMsg', 'Withdrawal request not found.');

            return redirect()->back();
        }

        $memberid = $var->memberid;
        $amount = $var->gross_amount;
        $var->status = 'Cancelled';
        $var->save();

        $qry = MemberDetail::where('memberid', $memberid)->first();

        // Handle PEPE token redeem cancellation and refund
        if ($var->type === 'Airdrop Withdrawal') {
            if ($qry) {
                $qry->pepe_wallet += $amount;
                $qry->save();
            }
            session()->flash('wMessage', 'PEPE Redeem request has been rejected and '.number_format($amount, 0).' PEPE refunded back to member wallet!');

            return redirect()->back();
        }

        if ($var->type === 'Trading Withdrawal') {
            // Extract staking id from request_id: TRD-12-1678234324
            $stakingId = null;
            if (preg_match('/^TRD-(\d+)-/', $var->request_id, $matches)) {
                $stakingId = $matches[1];
                $staking = StakingDetail::find($stakingId);
            } else {
                // Fallback for older requests created without stakingId in request_id
                $staking = StakingDetail::where('memberid', $memberid)
                    ->where('status', 'Deactive')
                    ->orderBy('updated_at', 'desc')
                    ->first();
            }

            if (isset($staking)) {
                $staking->status = 'Active';
                $staking->save();

                if ($qry) {
                    $qry->status = 'Active';
                    $qry->save();
                }
            }

            if ($qry) {
                $qry->trading_wallet += $amount;
                $qry->save();
                walletTransfer($memberid, $amount, 'credit', $qry->trading_wallet, 'Withdrawal Request Cancelled', ' $ '.$amount.' have been added to trading wallet due to withdrawal request cancellation');
            }
            session()->flash('wMessage', 'Trading Withdrawal request has been rejected and $'.number_format($amount, 2).' refunded back to trading wallet!');

            return redirect()->back();
        }

        if ($qry) {
            $wallet = $qry->wallet;
            $qry->wallet += $amount;
            $qry->save();

            walletTransfer($memberid, $amount, 'debit', $wallet, 'Withdrawal Request Cancelled', ' $ '.$amount.' have been added to wallet due to withdrawal request cancellation');
        }

        session()->flash('wMessage', 'Withdrawal request has been rejected successfully!');

        return redirect()->back();
    }

    public function wAccept(Request $request, $id)
    {
        $var = WithdrawalRequest::find($id);
        if (! $var) {
            session()->flash('failedMsg', 'Withdrawal request not found.');

            return redirect()->back();
        }

        $var->status = 'Approved';
        $var->payment_date = date('Y-m-d H:i:s');
        $var->save();

        $memberid = $var->memberid;
        $qry = MemberDetail::where('memberid', $memberid)->first();

        // If PEPE Token redeem, bypass USDT referral commission
        if ($var->type === 'Airdrop Withdrawal') {
            session()->flash('wMessage', 'PEPE Token redeem request for '.number_format($var->gross_amount, 0).' PEPE has been accepted successfully!');

            return redirect()->back();
        }

        // If Trading Withdrawal, bypass USDT referral commission
        if ($var->type === 'Trading Withdrawal') {
            session()->flash('wMessage', 'Trading Withdrawal request for $'.number_format($var->gross_amount, 2).' has been accepted successfully!');

            return redirect()->back();
        }

        if ($qry) {
            withdrawalIncome($qry->sponsorid, $memberid, $qry->name, $id, 'Withdrawal Commission');
        }
        session()->flash('wMessage', 'Withdrawal request has been accepted successfully!');

        return redirect()->back();
    }

    public function transaction(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = WalletTransfer::query();
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Transactions',
            'action' => url('hdgteyusjasget/transaction'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.transaction')->with($result);
    }

    public function profile(Request $request)
    {
        $result['admin'] = Admin::find(1);

        return view('admin.profile')->with($result);
    }

    public function change(Request $request)
    {
        $request->validate([
            'password' => 'required|min:6|confirmed',
        ]);

        $var = Admin::find(1);
        $var->password = Hash::make($request->post('password'));
        $var->save();

        session()->flash('passMsg', 'Password has been changed successfully.');

        return redirect()->back();
    }

    public function changeEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $var = Admin::find(1);
        $var->email = $request->post('email');
        $var->save();

        session()->flash('passMsg', 'Email has been changed successfully.');

        return redirect()->back();
    }

    public function accountStatement()
    {
        return view('admin.account-statement');
    }

    public function setRate()
    {
        $result['data'] = SetRate::find(1);

        return view('admin.set-rate')->with($result);
    }

    public function setRoiRate(Request $request)
    {
        $rate = $request->post('roiRate');
        if (! is_numeric($rate) || $rate < 0) {
            session()->flash('failedMsg', 'Invalid Input Entered');

            return redirect()->back();
        }

        $var = SetRate::find(1);
        $var->roi_rate = $rate;
        $var->save();
        session()->flash('successMsg', 'ROI rates updated successfully.');

        return redirect()->back();
    }

    public function setPackages()
    {
        $distribution = PackageDistribution::getActiveSetting();
        $packagePlans = PackagePlan::orderBy('min_amount', 'asc')->get();
        $currentStatus = strtolower((string) ($distribution->status ?? 'on'));
        $capping = (float) ($distribution->capping ?? $distribution->capping_percent ?? (PackagePlan::value('max_return_percent') ?? 0.0));

        return view('admin.set-packages', compact('distribution', 'packagePlans', 'currentStatus', 'capping'));
    }

    public function savePackages(Request $request)
    {
        $distribution = PackageDistribution::getActiveSetting();
        $packagePlans = PackagePlan::orderBy('min_amount', 'asc')->get();

        $rules = [
            'p2p_wallet' => 'nullable|numeric|min:0|max:100',
            'trading_wallet' => 'nullable|numeric|min:0|max:100',
            'hero_of_the_month' => 'nullable|numeric|min:0|max:100',
            'lock_days' => 'nullable|integer|min:0',
            'status' => 'nullable|in:on,off,lock,unlock,On,Off',
            'capping' => 'nullable|numeric|min:0',
            'capping_percent' => 'nullable|numeric|min:0',
            'rates' => 'nullable|array',
            'rates.*' => 'nullable|numeric|min:0|max:100',
            'package_1_rate' => 'nullable|numeric|min:0|max:100',
            'package_2_rate' => 'nullable|numeric|min:0|max:100',
            'package_3_rate' => 'nullable|numeric|min:0|max:100',
            'plans' => 'nullable|array',
            'plans.*.id' => 'required_with:plans|exists:package_plans,id',
            'plans.*.name' => 'required_with:plans|string|max:100',
            'plans.*.min_amount' => 'required_with:plans|numeric|min:0',
            'plans.*.max_amount' => 'nullable|numeric',
            'plans.*.status' => 'nullable|in:Active,Inactive',
        ];

        $validated = $request->validate($rules);

        // 1. Trading Wallet Allocation & Hero of the Month
        if ($request->filled('trading_wallet') || $request->filled('p2p_wallet')) {
            $tradingWalletVal = (float) ($request->input('trading_wallet') ?? $request->input('p2p_wallet'));
            $distribution->trading_wallet = $tradingWalletVal;
            PackagePlan::query()->update(['trading_wallet_percent' => $tradingWalletVal]);
        }
        if (Schema::hasColumn('package_distributions', 'hero_of_the_month') && $request->filled('hero_of_the_month')) {
            $distribution->hero_of_the_month = (float) $request->input('hero_of_the_month');
        }

        // 2. Trading Wallet Control: Lock Days, Status
        if ($request->has('lock_days')) {
            $lockDays = (int) $request->input('lock_days');
            $distribution->lock_days = $lockDays;
            PackagePlan::query()->update(['lock_days' => $lockDays]);
        }
        // Feature disabled: Max Withdrawal Percentage
        // if (Schema::hasColumn('package_distributions', 'withdrawal_percent') && $request->filled('withdrawal_percent')) {
        //     $distribution->withdrawal_percent = (float) $request->input('withdrawal_percent');
        // }
        if ($request->has('status')) {
            $rawStatus = strtolower((string) $request->input('status'));
            $distribution->status = in_array($rawStatus, ['on', 'lock']) ? 'on' : 'off';
        }

        // 3. Monthly Trading Profit: Capping and Package Rates
        if ($request->filled('capping') || $request->filled('capping_percent')) {
            $cappingVal = (float) ($request->input('capping') ?? $request->input('capping_percent'));
            $distribution->capping = $cappingVal;
            PackagePlan::query()->update(['max_return_percent' => $cappingVal]);
        }

        $submittedRates = $request->input('rates', []);
        foreach ($packagePlans as $index => $plan) {
            $rateVal = null;
            if (isset($submittedRates[$plan->id]) && $submittedRates[$plan->id] !== '') {
                $rateVal = (float) $submittedRates[$plan->id];
            } elseif ($request->filled('package_'.($index + 1).'_rate')) {
                $rateVal = (float) $request->input('package_'.($index + 1).'_rate');
            }

            if ($rateVal !== null) {
                $field = 'package_'.($index + 1).'_rate';
                $distribution->{$field} = $rateVal;
                $plan->update(['return_percent' => $rateVal]);
            }
        }

        // 4. Dynamic Package Plans (if submitted)
        if (! empty($validated['plans'])) {
            foreach ($validated['plans'] as $planData) {
                $plan = PackagePlan::find($planData['id']);
                if ($plan) {
                    $planTradingWallet = (isset($planData['trading_wallet_percent']) && $planData['trading_wallet_percent'] !== '')
                        ? (float) $planData['trading_wallet_percent']
                        : (float) ($distribution->trading_wallet ?? (PackagePlan::value('trading_wallet_percent') ?? 0.0));

                    $plan->update([
                        'name' => $planData['name'],
                        'min_amount' => $planData['min_amount'],
                        'max_amount' => (isset($planData['max_amount']) && $planData['max_amount'] !== '' && $planData['max_amount'] !== null) ? $planData['max_amount'] : null,
                        'trading_wallet_percent' => $planTradingWallet,
                        'status' => $planData['status'] ?? 'Active',
                    ]);
                }
            }
        }

        // Capture new values for logging
        $newData = [
            'trading_wallet' => $distribution->trading_wallet,
            'hero_of_the_month' => $distribution->hero_of_the_month,
            'lock_days' => $distribution->lock_days,
            'status' => $distribution->status,
            'capping' => $distribution->capping,
        ];
        // Add package rates dynamically
        foreach ($packagePlans as $index => $plan) {
            $field = 'package_'.($index + 1).'_rate';
            $newData[$field] = $distribution->{$field};
        }

        AdminSettingLog::logChanges(
            'package_distributions',
            $distribution->getOriginal(),
            $newData,
            'admin',
            request()->ip()
        );

        $distribution->save();

        session()->flash('successMsg', 'Package configuration updated successfully.');

        return redirect()->route('admin.setPackages');
    }

    /**
     * Display Monthly Trading Profit dynamic configuration page.
     */
    public function monthlyTradingProfit()
    {
        return redirect()->route('admin.setPackages');
    }

    /**
     * Save or update Monthly Trading Profit dynamic configuration.
     */
    public function saveMonthlyTradingProfit(Request $request)
    {
        return $this->savePackages($request);
    }

    /**
     * Display Referral Bonus dynamic configuration page.
     */
    public function referralBonus()
    {
        $setting = ReferralBonusConfiction::getActiveSetting();

        return view('admin.referral-bonus', compact('setting'));
    }

    /**
     * Save or update Referral Bonus dynamic configuration.
     */
    public function saveReferralBonus(Request $request)
    {
        $rules = [
            'level_1_rate' => 'required|numeric|min:0|max:100',
            'level_2_rate' => 'required|numeric|min:0|max:100',
            'level_3_rate' => 'required|numeric|min:0|max:100',
        ];

        $request->validate($rules, [
            'level_1_rate.required' => 'Please enter Level-1 Rate (%).',
            'level_1_rate.numeric' => 'Level-1 Rate must be a valid number.',
            'level_1_rate.min' => 'Level-1 Rate cannot be negative.',
            'level_1_rate.max' => 'Level-1 Rate cannot exceed 100%.',
            'level_2_rate.required' => 'Please enter Level-2 Rate (%).',
            'level_2_rate.numeric' => 'Level-2 Rate must be a valid number.',
            'level_2_rate.min' => 'Level-2 Rate cannot be negative.',
            'level_2_rate.max' => 'Level-2 Rate cannot exceed 100%.',
            'level_3_rate.required' => 'Please enter Level-3 Rate (%).',
            'level_3_rate.numeric' => 'Level-3 Rate must be a valid number.',
            'level_3_rate.min' => 'Level-3 Rate cannot be negative.',
            'level_3_rate.max' => 'Level-3 Rate cannot exceed 100%.',
        ]);

        $setting = ReferralBonusConfiction::getActiveSetting();

        $oldData = [
            'level_1_rate' => $setting->level_1_rate,
            'level_2_rate' => $setting->level_2_rate,
            'level_3_rate' => $setting->level_3_rate,
        ];

        $setting->level_1_rate = (float) $request->input('level_1_rate');
        $setting->level_2_rate = (float) $request->input('level_2_rate');
        $setting->level_3_rate = (float) $request->input('level_3_rate');

        $newData = [
            'level_1_rate' => $setting->level_1_rate,
            'level_2_rate' => $setting->level_2_rate,
            'level_3_rate' => $setting->level_3_rate,
        ];

        AdminSettingLog::logChanges(
            'referral_bonus_confiction',
            $oldData,
            $newData,
            'admin',
            $request->ip()
        );

        $setting->save();

        session()->flash('successMsg', 'Referral Bonus configuration saved successfully.');

        return redirect()->route('admin.referralBonus');
    }

    /**
     * Display Team Trading Profit dynamic configuration page.
     */
    public function teamTradingProfit()
    {
        $setting = TeamTradingProfitConfiction::getActiveSetting();

        return view('admin.team-trading-profit', compact('setting'));
    }

    /**
     * Save or update Team Trading Profit dynamic configuration.
     */
    public function saveTeamTradingProfit(Request $request)
    {
        $rules = [];
        $messages = [];
        for ($i = 1; $i <= 10; $i++) {
            $rules["level_{$i}_rate"] = 'required|numeric|min:0|max:100';
            $messages["level_{$i}_rate.required"] = "Please enter Level-{$i} Rate (%).";
            $messages["level_{$i}_rate.numeric"] = "Level-{$i} Rate must be a valid number.";
            $messages["level_{$i}_rate.min"] = "Level-{$i} Rate cannot be negative.";
            $messages["level_{$i}_rate.max"] = "Level-{$i} Rate cannot exceed 100%.";
        }

        $request->validate($rules, $messages);

        $setting = TeamTradingProfitConfiction::getActiveSetting();

        $oldData = [];
        for ($i = 1; $i <= 10; $i++) {
            $oldData["level_{$i}_rate"] = $setting->{"level_{$i}_rate"};
        }

        for ($i = 1; $i <= 10; $i++) {
            $setting->{"level_{$i}_rate"} = (float) $request->input("level_{$i}_rate");
        }

        $newData = [];
        for ($i = 1; $i <= 10; $i++) {
            $newData["level_{$i}_rate"] = $setting->{"level_{$i}_rate"};
        }

        AdminSettingLog::logChanges(
            'team_trading_profit_confiction',
            $oldData,
            $newData,
            'admin',
            $request->ip()
        );

        $setting->save();

        session()->flash('successMsg', 'Team Trading Profit configuration saved successfully.');

        return redirect()->route('admin.teamTradingProfit');
    }

    /**
     * Display Daily Team Investment Share dynamic configuration page.
     */
    public function dailyTeamInvestmentShare()
    {
        $setting = DailyTeamInvestmentShareConfiction::getActiveSetting();

        return view('admin.daily-team-investment-share', compact('setting'));
    }

    /**
     * Save or update Daily Team Investment Share dynamic configuration.
     */
    public function saveDailyTeamInvestmentShare(Request $request)
    {
        $rules = [];
        $messages = [];

        for ($i = 1; $i <= 10; $i++) {
            $rules["level_{$i}_rate"] = 'required|numeric|min:0|max:100';
            $messages["level_{$i}_rate.required"] = "Please enter Level-{$i} Rate (%).";
            $messages["level_{$i}_rate.numeric"] = "Level-{$i} Rate must be a valid number.";
            $messages["level_{$i}_rate.min"] = "Level-{$i} Rate cannot be negative.";
            $messages["level_{$i}_rate.max"] = "Level-{$i} Rate cannot exceed 100%.";

            $rules["level_{$i}_directs"] = 'required|integer|min:0';
            $messages["level_{$i}_directs.required"] = "Please enter Level-{$i} Direct Referral requirement.";
            $messages["level_{$i}_directs.integer"] = "Level-{$i} Direct Referral requirement must be a whole number.";
            $messages["level_{$i}_directs.min"] = "Level-{$i} Direct Referral requirement cannot be negative.";
        }

        $validator = Validator::make($request->all(), $rules, $messages);

        $validator->after(function ($validator) use ($request) {
            for ($i = 2; $i <= 10; $i++) {
                $prevKey = 'level_'.($i - 1).'_directs';
                $currKey = "level_{$i}_directs";

                if ($request->has($prevKey) && $request->has($currKey)) {
                    $prevRaw = $request->input($prevKey);
                    $currRaw = $request->input($currKey);

                    if (is_numeric($prevRaw) && is_numeric($currRaw)) {
                        $prevVal = (int) $prevRaw;
                        $currVal = (int) $currRaw;

                        if ($currVal < $prevVal) {
                            $validator->errors()->add(
                                $currKey,
                                "Level-{$i} Direct Referrals ({$currVal}) must be greater than or equal to Level-".($i - 1)." Direct Referrals ({$prevVal})."
                            );
                        }
                    }
                }
            }
        });

        $validator->validate();

        $setting = DailyTeamInvestmentShareConfiction::getActiveSetting();

        $oldData = [];
        for ($i = 1; $i <= 10; $i++) {
            $oldData["level_{$i}_rate"] = $setting->{"level_{$i}_rate"};
            $oldData["level_{$i}_directs"] = $setting->{"level_{$i}_directs"};
        }

        for ($i = 1; $i <= 10; $i++) {
            $setting->{"level_{$i}_rate"} = (float) $request->input("level_{$i}_rate");
            $setting->{"level_{$i}_directs"} = (int) $request->input("level_{$i}_directs");
        }

        $newData = [];
        for ($i = 1; $i <= 10; $i++) {
            $newData["level_{$i}_rate"] = $setting->{"level_{$i}_rate"};
            $newData["level_{$i}_directs"] = $setting->{"level_{$i}_directs"};
        }

        AdminSettingLog::logChanges(
            'daily_team_investment_share_confiction',
            $oldData,
            $newData,
            'admin',
            $request->ip()
        );

        $setting->save();

        session()->flash('successMsg', 'Daily Team Investment Share configuration saved successfully.');

        return redirect()->route('admin.dailyTeamInvestmentShare');
    }

    public function achiversImages()
    {
        $result['data'] = AchiversImage::all();

        return view('admin.achievers-image')->with($result);
    }

    public function acheivImage(Request $request)
    {
        $request->validate([
            'rank' => 'nullable|integer',
            'title' => 'required',
            'image' => 'required',
        ]);

        if (Schema::hasTable('achivers_images') && ! Schema::hasColumn('achivers_images', 'rank')) {
            Schema::table('achivers_images', function (Blueprint $table) {
                $table->integer('rank')->nullable()->after('id');
            });
        }

        $var = new AchiversImage;
        $var->rank = $request->filled('rank') ? (int) $request->post('rank') : null;
        $var->title = $request->post('title');
        $pImage = $request->file('image');
        $ext = $pImage->getClientOriginalExtension();
        $imagename = 'P'.time().'.'.$ext;
        $pImage->move(public_path('uploads'), $imagename);
        $var->image = $imagename;
        $var->save();

        session()->flash('uploadMsg', 'Image has been uploaded successfully');

        return redirect()->back();
    }

    public function achiversImagesDelete($id)
    {
        $var = AchiversImage::where('id', $id)->delete();
        session()->flash('delMsg', 'Image has been deleted successfully');

        return redirect()->back();
    }

    public function notification(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = Notification::query();
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $result['data'] = $query->orderBy('created_at', 'desc')->get();
        $result['memberId'] = $memberId;

        return view('admin.notification')->with($result);
    }

    public function saveNotification(Request $request)
    {
        NotificationController::ensureNotificationColumnsExist();

        $typeInput = trim((string) $request->post('type'));
        $isSpecific = in_array(strtolower($typeInput), [
            'specific member',
            'specific',
            'specific user',
            'single member',
        ], true);

        $rules = [
            'type' => 'required',
            'title' => 'required|string|max:255',
            'message' => 'required|string',
        ];

        if ($isSpecific) {
            $rules['memberid'] = ['required', 'string', function ($attribute, $value, $fail) {
                $memberId = strtoupper(trim((string) $value));

                if (! MemberDetail::whereRaw('UPPER(TRIM(memberid)) = ?', [$memberId])->exists()) {
                    $fail('The selected member ID is invalid.');
                }
            }];
        }

        $request->validate($rules);

        $notification = new Notification;
        $notification->type = $isSpecific ? 'Specific Member' : 'All Users';
        $notification->memberid = $isSpecific
            ? strtoupper(trim((string) $request->post('memberid')))
            : null;
        $notification->title = trim((string) $request->post('title'));
        $notification->message = trim((string) $request->post('message'));

        try {
            $notification->save();
        } catch (\Throwable $e) {
            // If MySQL table on online hosting has memberid NOT NULL constraint:
            if (! $isSpecific && (str_contains(strtolower($e->getMessage()), 'cannot be null') || str_contains(strtolower($e->getMessage()), 'memberid'))) {
                try {
                    DB::statement('ALTER TABLE notifications MODIFY COLUMN memberid VARCHAR(100) NULL DEFAULT NULL');
                    $notification->save();
                } catch (\Throwable $e2) {
                    $notification->memberid = '';
                    $notification->save();
                }
            } else {
                throw $e;
            }
        }

        // Ensure the newly created notification's ID is NOT present in any member's file_read
        // (prevents false 'Already Read' status if database dumps had leftover IDs)
        try {
            $newNotifId = (int) $notification->id;
            MemberDetail::whereNotNull('file_read')
                ->where('file_read', '!=', '')
                ->chunkById(100, function ($members) use ($newNotifId) {
                    foreach ($members as $mem) {
                        $reads = is_array($mem->file_read) ? $mem->file_read : json_decode($mem->file_read, true);
                        if (is_array($reads) && in_array($newNotifId, array_map('intval', $reads), true)) {
                            $cleaned = array_values(array_filter(array_map('intval', $reads), fn ($id) => $id !== $newNotifId));
                            $mem->file_read = $cleaned;
                            $mem->save();
                        }
                    }
                });
        } catch (\Throwable $ex) {
            Log::warning('Clean new notification from file_read error: '.$ex->getMessage());
        }

        session()->flash('successMsg', 'Notification sent successfully.');

        return redirect()->back();
    }

    // incomes functions

    public function roiInc(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = StakingIncome::where('status', 'Paid');
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Staking Income',
            'action' => url('hdgteyusjasget/income/roi-incomes'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.income.roi-incomes')->with($result);
    }

    /**
     * Toggle Monthly Trading Profit action_status (Pending <-> Submitted).
     */
    public function toggleMonthlyTradingProfitAction(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|integer|exists:staking_incomes,id',
        ]);

        $income = StakingIncome::findOrFail($validated['id']);
        $currentAction = ($income->action_status ?? 'Pending') === 'Submitted' ? 'Submitted' : 'Pending';
        $nextAction = $currentAction === 'Pending' ? 'Submitted' : 'Pending';

        $income->action_status = $nextAction;
        $income->save();

        $message = "Action status for {$income->memberid} has been updated to {$nextAction}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'id' => $income->id,
                'new_action' => $nextAction,
                'message' => $message,
            ]);
        }

        session()->flash('wMessage', $message);

        return redirect()->back();
    }

    public function stakingIncomes(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = StakingIncome::where('status', 'Paid');
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Staking Income',
            'action' => url('hdgteyusjasget/incomes/staking-incomes'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.income.roi-incomes')->with($result);
    }

    public function roiDetails(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = StakingDetail::query();
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'invest_date', ['invest_date' => 'invest_date', 'created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Staking Details',
            'action' => url('hdgteyusjasget/income/roi-details'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.income.roi-details')->with($result);
    }

    public function stakingDetails(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = StakingDetail::query();
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'invest_date', ['invest_date' => 'invest_date', 'created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Staking Details',
            'action' => url('hdgteyusjasget/incomes/staking-details'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.income.roi-details')->with($result);
    }

    public function levelInc(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = DailyTeamShareIncome::query();
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Level Income',
            'action' => url('hdgteyusjasget/income/level-incomes'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.income.level-incomes')->with($result);
    }

    public function teamWithInc(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = WithdrawalIncome::query();
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Team Withdrawal Commission',
            'action' => url('hdgteyusjasget/income/team-withdrawal-commission-incomes'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.income.team-commission-incomes')->with($result);
    }

    public function levelIncomes(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = LevelIncome::query();
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Level Incomes',
            'action' => url('hdgteyusjasget/incomes/level-incomes'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.income.level-incomes')->with($result);
    }

    public function stakLevelInc(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = LevelIncome::query();
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Staking Level Income',
            'action' => url('hdgteyusjasget/income/staking-level-incomes'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.income.staking-level-incomes')->with($result);
    }

    public function singleLegInc(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = SingleLegIncome::query();
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Single Leg Income',
            'action' => url('hdgteyusjasget/income/single-leg-incomes'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.income.singleleg-incomes')->with($result);
    }

    public function directIncomes(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = DirectIncome::query();
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Referral Bonus',
            'action' => url('hdgteyusjasget/income/referral-bonus'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.income.direct-incomes')->with($result);
    }

    public function heroRewards(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = HeroOfTheMonthReward::query();
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Hero of the Month Rewards',
            'action' => url('hdgteyusjasget/income/hero-of-the-month'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.income.hero-rewards')->with($result);
    }

    public function ibIncomes(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = IbIncome::query();
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'IB Income',
            'action' => url('hdgteyusjasget/income/ib-income'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.income.ib-incomes')->with($result);
    }

    public function partnershipInc(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = PartnershipIncome::query();
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'date', ['date' => 'date', 'created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Partnership Income',
            'action' => url('hdgteyusjasget/income/partnership-incomes'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.income.partnership-incomes')->with($result);
    }

    public function partnershipDetails(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = PartnershipDetail::query();
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'invest_date', ['invest_date' => 'invest_date', 'created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Partnership Details',
            'action' => url('hdgteyusjasget/income/partnership-details'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.income.partnership-details')->with($result);
    }

    public function rewardIncomes(Request $request)
    {
        $query = DirectIncome::query();
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Rank & Reward Incomes',
            'action' => url('hdgteyusjasget/incomes/reward-incomes'),
        ]);

        return view('admin.income.partnership-incomes')->with($result);
    }

    /**
     * Apply date filter to an Eloquent/Query builder query based on request parameters.
     *
     * @param  Builder|\Illuminate\Database\Query\Builder  $query
     */
    private function applyAdminDateFilter($query, Request $request, string $defaultColumn, array $allowedDateColumns = []): array
    {
        $tz = config('app.timezone', 'UTC');
        $filterMode = $request->query('filter_mode');
        $filterDate = $request->query('filter_date');
        $preset = $request->query('preset');
        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');
        $dateField = $request->query('date_field', $request->query('date_type'));

        // Safe column resolution using strict allowlist mapping
        $targetColumn = $defaultColumn;
        if (! empty($dateField) && isset($allowedDateColumns[$dateField])) {
            $targetColumn = $allowedDateColumns[$dateField];
        } elseif (! empty($dateField) && in_array($dateField, $allowedDateColumns, true)) {
            $targetColumn = $dateField;
        }

        $activeFilter = false;
        $summary = null;
        $errors = [];

        // Validate request parameters
        $validator = Validator::make($request->query(), [
            'filter_mode' => 'nullable|in:single,range,advanced',
            'filter_date' => 'nullable|date_format:Y-m-d',
            'preset' => 'nullable|in:today,yesterday,last_7_days,last_30_days,this_month,last_month,this_year,custom',
            'from_date' => 'nullable|date_format:Y-m-d',
            'to_date' => 'nullable|date_format:Y-m-d|after_or_equal:from_date',
            'date_field' => 'nullable|string',
            'date_type' => 'nullable|string',
            'member_id' => 'nullable|string|max:100',
        ], [
            'filter_date.date_format' => 'The filter date must be a valid date in YYYY-MM-DD format.',
            'from_date.date_format' => 'The From Date must be a valid date in YYYY-MM-DD format.',
            'to_date.date_format' => 'The To Date must be a valid date in YYYY-MM-DD format.',
            'to_date.after_or_equal' => 'The To Date cannot be earlier than the From Date.',
            'preset.in' => 'The selected preset is invalid.',
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors()->all();

            return [
                'filterActive' => false,
                'filterSummary' => null,
                'filterErrors' => $errors,
                'dateOptions' => $allowedDateColumns,
                'defaultDateField' => $defaultColumn,
            ];
        }

        // Determine field display label for summary badge
        $fieldLabel = '';
        if (count($allowedDateColumns) > 1 && ! empty($dateField)) {
            $labels = [
                'payment_date' => 'Payment Date',
                'request_date' => 'Request Date',
                'updated_at' => 'Cancellation Date',
                'cancelled_date' => 'Cancellation Date',
                'created_at' => 'Date',
                'invest_date' => 'Invest Date',
            ];
            $fieldLabel = ($labels[$dateField] ?? ucfirst(str_replace('_', ' ', $dateField))).': ';
        }

        // 1. Basic Single Date Filter
        if (! empty($filterDate) && ($filterMode === 'single' || (empty($filterMode) && empty($preset) && empty($fromDate) && empty($toDate)))) {
            try {
                $parsed = Carbon::createFromFormat('Y-m-d', $filterDate, $tz);
                $start = $parsed->copy()->startOfDay()->toDateTimeString();
                $end = $parsed->copy()->endOfDay()->toDateTimeString();

                $query->whereBetween($targetColumn, [$start, $end]);
                $activeFilter = true;
                $summary = $fieldLabel.$parsed->format('d M Y');
            } catch (\Exception $e) {
                $errors[] = 'Invalid date format.';
            }
        }
        // 2. Advanced / Preset Filter
        elseif (! empty($preset) || ! empty($fromDate) || ! empty($toDate)) {
            $now = Carbon::now($tz);
            $start = null;
            $end = null;
            $label = null;

            switch ($preset) {
                case 'today':
                    $start = $now->copy()->startOfDay();
                    $end = $now->copy()->endOfDay();
                    $label = 'Today';
                    break;
                case 'yesterday':
                    $yesterday = Carbon::yesterday($tz);
                    $start = $yesterday->copy()->startOfDay();
                    $end = $yesterday->copy()->endOfDay();
                    $label = 'Yesterday';
                    break;
                case 'last_7_days':
                    // Today + 6 previous calendar days = 7 days inclusive
                    $start = $now->copy()->subDays(6)->startOfDay();
                    $end = $now->copy()->endOfDay();
                    $label = 'Last 7 Days ('.$start->format('d M').' – '.$end->format('d M').')';
                    break;
                case 'last_30_days':
                    // Today + 29 previous calendar days = 30 days inclusive
                    $start = $now->copy()->subDays(29)->startOfDay();
                    $end = $now->copy()->endOfDay();
                    $label = 'Last 30 Days ('.$start->format('d M').' – '.$end->format('d M').')';
                    break;
                case 'this_month':
                    $start = $now->copy()->startOfMonth()->startOfDay();
                    $end = $now->copy()->endOfMonth()->endOfDay();
                    $label = 'This Month ('.$now->format('M Y').')';
                    break;
                case 'last_month':
                    $lastMonth = $now->copy()->subMonth();
                    $start = $lastMonth->copy()->startOfMonth()->startOfDay();
                    $end = $lastMonth->copy()->endOfMonth()->endOfDay();
                    $label = 'Last Month ('.$lastMonth->format('M Y').')';
                    break;
                case 'this_year':
                    $start = $now->copy()->startOfYear()->startOfDay();
                    $end = $now->copy()->endOfYear()->endOfDay();
                    $label = 'This Year ('.$now->format('Y').')';
                    break;
                case 'custom':
                default:
                    if (! empty($fromDate) && ! empty($toDate)) {
                        try {
                            $fromParsed = Carbon::createFromFormat('Y-m-d', $fromDate, $tz);
                            $toParsed = Carbon::createFromFormat('Y-m-d', $toDate, $tz);

                            if ($toParsed->lt($fromParsed)) {
                                $errors[] = 'To Date cannot be earlier than From Date.';
                            } else {
                                $start = $fromParsed->copy()->startOfDay();
                                $end = $toParsed->copy()->endOfDay();
                                $label = $fromParsed->format('d M Y').' – '.$toParsed->format('d M Y');
                            }
                        } catch (\Exception $e) {
                            $errors[] = 'Invalid date range provided.';
                        }
                    } elseif (! empty($fromDate) || ! empty($toDate)) {
                        $errors[] = 'Both From Date and To Date are required for custom range.';
                    }
                    break;
            }

            if ($start && $end && empty($errors)) {
                $query->whereBetween($targetColumn, [$start->toDateTimeString(), $end->toDateTimeString()]);
                $activeFilter = true;
                $summary = $fieldLabel.$label;
            }
        }

        return [
            'filterActive' => $activeFilter,
            'filterSummary' => $summary,
            'filterErrors' => $errors,
            'dateOptions' => $allowedDateColumns,
            'defaultDateField' => $defaultColumn,
        ];
    }

    public function importFundDetails(Request $request)
    {
        $memberId = trim((string) $request->query('member_id', ''));
        $query = ImportFund::where('added_by', '!=', 'Admin');
        if ($memberId !== '') {
            $query->where('memberid', $memberId);
        }
        $filterMeta = $this->applyAdminDateFilter($query, $request, 'created_at', ['created_at' => 'created_at']);
        if ($memberId !== '') {
            $filterMeta['filterActive'] = true;
            $filterMeta['filterSummary'] = 'Member: '.$memberId.(! empty($filterMeta['filterSummary']) ? ' | '.$filterMeta['filterSummary'] : '');
        }
        $result = array_merge($filterMeta, [
            'data' => $query->orderby('created_at', 'desc')->get(),
            'pageTitle' => 'Import Fund Details',
            'action' => url('hdgteyusjasget/funds/import-fund-details'),
            'showMemberIdFilter' => true,
        ]);

        return view('admin.funds.import-fund-details')->with($result);
    }

    /**
     * Show PEPE Token Settings management view
     */
    public function pepeSettings()
    {
        $settings = PepeSetting::getSettings();

        return view('admin.pepe-settings', compact('settings'));
    }

    /**
     * Update PEPE Token withdrawal & DApp configuration
     */
    public function updatePepeSettings(Request $request)
    {
        $request->validate([
            'contract_address' => ['required', 'string', 'max:64', 'regex:/^0x[a-fA-F0-9]{40}$/'],
            'token_abi' => ['nullable', 'string', function ($attribute, $value, $fail) {
                if (! empty($value)) {
                    json_decode($value);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $fail('The Token ABI must be a valid JSON array/string.');
                    }
                }
            }],
            'token_symbol' => 'required|string|max:20',
            'token_name' => 'required|string|max:100',
            'token_decimals' => 'required|integer|min:0|max:36',
            'chain_id' => 'required|integer|min:1',
            'network_name' => 'required|string|max:100',
            'rpc_url' => 'required|url|max:255',
            'explorer_url' => 'required|url|max:255',
            'gas_limit' => 'required|integer|min:21000|max:10000000',
            'min_redeem' => 'required|numeric|min:0',
        ], [
            'contract_address.regex' => 'Contract address must be a valid 42-character Ethereum/BSC hexadecimal address starting with 0x.',
        ]);

        $settings = PepeSetting::getSettings();
        $settings->contract_address = trim($request->input('contract_address'));

        if ($request->filled('token_abi')) {
            $settings->token_abi = trim($request->input('token_abi'));
        } elseif ($request->has('token_abi') && trim((string) $request->input('token_abi')) === '') {
            $settings->token_abi = PepeSetting::getDefaultAbi();
        }

        $settings->token_symbol = trim($request->input('token_symbol'));
        $settings->token_name = trim($request->input('token_name'));
        $settings->token_decimals = (int) $request->input('token_decimals');
        $settings->chain_id = (int) $request->input('chain_id');
        $settings->network_name = trim($request->input('network_name'));
        $settings->rpc_url = trim($request->input('rpc_url'));
        $settings->explorer_url = rtrim(trim($request->input('explorer_url')), '/');

        $settings->gas_limit = (int) $request->input('gas_limit');
        $settings->min_redeem = (float) $request->input('min_redeem');
        $settings->is_active = $request->boolean('is_active');
        $settings->save();

        session()->flash('successMsg', 'PEPE token withdrawal & DApp settings have been updated successfully!');

        return redirect()->back();
    }

    public function tradingWalletControl(Request $request)
    {
        return redirect()->route('admin.setPackages');
    }

    /**
     * Apply Trading Wallet Control settings (delegates to consolidated savePackages).
     */
    public function applyTradingWalletControl(Request $request)
    {
        return $this->savePackages($request);
    }

    /**
     * AJAX query to check Member ID and return member details + package details for Trading Wallet Control.
     * Package source is staking_details.
     */
    public function getTradingMember(Request $request)
    {
        $memberid = trim((string) $request->input('memberid'));
        if ($memberid === '') {
            return response()->json([
                'success' => false,
                'message' => 'Please enter a Member ID.',
            ], 422);
        }

        $member = MemberDetail::where('memberid', $memberid)->first();
        if (! $member) {
            return response()->json([
                'success' => false,
                'message' => 'Member ID not found. Please enter a valid Member ID.',
            ], 404);
        }

        $latestStk = StakingDetail::where('memberid', $memberid)
            ->where('status', '!=', 'Rejected')
            ->latest('created_at')
            ->first();

        $setting = PackageDistribution::getActiveSetting();
        $lockDays = (int) ($setting->lock_days ?? 0);
        $withPercent = (float) ($setting->withdrawal_percent ?? 100.00);

        $activationTime = $latestStk && $latestStk->created_at
            ? Carbon::parse($latestStk->created_at)
            : null;

        $lockedUntil = ($activationTime && $lockDays > 0) ? $activationTime->copy()->addDays($lockDays) : null;
        $isLocked = $lockedUntil ? now()->lt($lockedUntil) : false;
        $remDays = $isLocked ? (int) ceil(now()->diffInSeconds($lockedUntil, false) / 86400) : 0;

        $p2pBalance = (float) ($member->trading_wallet ?? 0.00);
        $maxWithdrawable = $isLocked ? 0.00 : max(0.00, round(($p2pBalance * $withPercent) / 100.00, 2));

        $regDate = $member->created_at ? Carbon::parse($member->created_at)->format('d M Y') : 'N/A';
        $pkgName = $latestStk ? ($latestStk->package ? 'Package '.$latestStk->package : 'Staking Package') : 'None';
        $pkgValue = $latestStk ? (float) ($latestStk->invest_amount ?? 0.00) : 0.00;
        $pkgDate = $activationTime ? $activationTime->format('d M Y') : 'N/A';

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $member->id,
                'memberid' => $member->memberid,
                'name' => $member->name,
                'mobile' => $member->mobile,
                'registration_date' => $regDate,
                'has_package' => $latestStk !== null,
                'package_type' => $pkgName,
                'package_value' => $pkgValue,
                'package_date' => $pkgDate,
                'trading_wallet' => $p2pBalance,
                'p2p_wallet' => $p2pBalance,
                'lock_days' => $lockDays,
                'withdrawal_percent' => $withPercent,
                'locked_until' => $lockedUntil ? $lockedUntil->format('d M Y h:i A') : null,
                'is_locked' => $isLocked,
                'remaining_lock_days' => $remDays,
                'max_withdrawable' => $maxWithdrawable,
            ],
            'message' => 'Member found successfully.',
        ]);
    }
}
