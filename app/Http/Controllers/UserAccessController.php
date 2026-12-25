<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\MemberDetail;
use App\Services\DappAuthService;
use App\Services\PepeRewardService;
use App\Services\WalletSignatureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class UserAccessController extends Controller
{
    public function index(Request $request)
    {
        if (session()->has('MEMBER_ID')) {
            session()->put('show_dashboard_popup', true);

            return redirect('member/dashboard');
        }

        if (DappAuthService::isDappBrowserRequest($request)) {
            $member = DappAuthService::restoreFromCookie($request, true);
            if ($member) {
                return redirect('member/dashboard?entry=login');
            }
        }

        return redirect('/');
    }

    public function walletNonce(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'address' => ['required', 'string', 'regex:/^0x[a-fA-F0-9]{40}$/'],
        ]);

        return response()->json([
            'message' => WalletSignatureService::issueChallenge($request, $validated['address']),
        ]);
    }

    public function walletLoginNonce(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'wallet' => ['nullable', Rule::in(WalletSignatureService::LOGIN_WALLETS)],
        ]);

        return response()->json([
            'nonce' => WalletSignatureService::issueLoginNonce($request, $validated['wallet'] ?? null),
        ]);
    }

    public function addressValidate(Request $request)
    {
        $validated = $request->validate([
            'address' => ['required', 'string', 'regex:/^0x[a-fA-F0-9]{40}$/'],
            'signature' => ['required', 'string', 'max:200'],
            'message' => ['nullable', 'string', 'max:2000'],
            'wallet' => ['nullable', Rule::in(WalletSignatureService::LOGIN_WALLETS)],
        ]);

        $address = trim((string) $validated['address']);
        $verified = isset($validated['message'])
            ? WalletSignatureService::verifyLoginMessage($request, $address, $validated['message'], $validated['signature'], $validated['wallet'] ?? null)
            : WalletSignatureService::verifyChallenge($request, $address, $validated['signature']);
        if (! $verified) {
            return response()->json([
                'code' => -2,
                'message' => 'Wallet signature could not be verified. Please try again.',
            ], 422);
        }

        $isDapp = DappAuthService::isDappBrowserRequest($request);
        $var = DappAuthService::findMemberByWallet($address);
        if ($var) {
            if ($var->status === 'Blocked') {
                return response()->json([
                    'code' => -1,
                    'message' => 'Your account has been blocked. Please contact support.',
                ]);
            }

            $request->session()->regenerate();
            DappAuthService::establishSession($request, $var, $isDapp, true);

            return response()->json([
                'code' => 1,
                'memberid' => $var->memberid,
                'redirect' => url('member/dashboard?entry=login'),
            ]);
        }

        session()->put('address', $address);
        session()->put(WalletSignatureService::VERIFIED_WALLET_SESSION_KEY, $address);

        return response()->json([
            'code' => 0,
            'address' => $address,
            'redirect' => url('/member/register/'.(session('sponsorid') ?: '1')),
        ]);
    }

    public function register(Request $request, $sid)
    {
        $cleanSid = strtoupper(trim((string) $sid));
        if ($sid != 1 && $cleanSid !== '') {
            session()->put('sponsorid', $cleanSid);
        }

        $isDapp = DappAuthService::isDappBrowserRequest($request);
        if ($isDapp) {
            $authenticatedMember = DappAuthService::restoreFromCookie($request, true);
            if ($authenticatedMember) {
                return redirect('member/dashboard?entry=login');
            }
        } elseif (! session()->has(WalletSignatureService::VERIFIED_WALLET_SESSION_KEY)) {
            if (session()->has('MEMBER_ID')) {
                return redirect('member/dashboard');
            }

            return response()
                ->view('member.access.connect-wallet', ['sponsorId' => session('sponsorid', '1')])
                ->header('Cache-Control', 'no-store, private');
        }

        $result['cdata'] = Country::all();
        $result['rootSponsorId'] = MemberDetail::where('sponsorid', 'Root')->value('memberid');
        $result['walletAddress'] = session(WalletSignatureService::VERIFIED_WALLET_SESSION_KEY);
        $result['sponsorId'] = session('sponsorid', $sid != 1 ? $cleanSid : '');

        return view('member.access.register')->with($result);
    }

    public function userRegister(Request $request)
    {
        // Check if email is verified
        if (! session()->get('email_verified') || session()->get('verified_email') !== $request->post('email')) {
            session()->flash('failedMsg', 'Please verify your email address before completing registration.');

            return redirect()->back()->withInput();
        }
        $request->validate([
            'sponsorid' => 'required|exists:member_details,memberid',
            'name' => 'required',
            'email' => 'required|email',
            'mobile' => 'required|numeric|unique:member_details,mobile',
            'country' => 'required',
        ]);

        $userAddress = (string) session(WalletSignatureService::VERIFIED_WALLET_SESSION_KEY);
        if (! preg_match('/^0x[a-fA-F0-9]{40}$/', $userAddress)) {
            session()->flash('failedMsg', 'Please connect your wallet and sign the message before completing registration.');

            return redirect()->back()->withInput();
        }
        session()->put('address', $userAddress);
        $email = $request->post('email');
        $mobile = $request->post('mobile');
        $phoneCode = $request->post('phone_code');
        $sponsorid = strtoupper($request->post('sponsorid'));
        $country = $request->post('country');

        $spon = MemberDetail::where('memberid', $sponsorid)->first();

        // Double check email doesn't already exist
        $existingUser = MemberDetail::where('email', $request->post('email'))->first();
        if ($existingUser) {
            session()->flash('failedMsg', 'This email is already registered. Please use a different email address.');

            return redirect()->back()->withInput();
        }

        // if ($spon->status == 'Temp') {
        //     session()->flash('failedMsg', 'This sponsorid is not activated');

        //     return redirect()->back();
        // }

        $check1 = MemberDetail::where('mobile', $mobile)->first();
        if ($check1) {
            session()->flash('failedMsg', 'This mobile no is already registered. Please change mobile no');

            return redirect()->back();
        }

        $country_c = Country::where('name', $country)->first();
        $cou_code = $country_c->iso3;
        if ($cou_code == null) {
            session()->flash('failedMsg', 'Please select Other country. Country code not found');

            return redirect()->back();
        }

        if ($spon) {

            $check2 = DappAuthService::findMemberByWallet($userAddress);
            if (! $check2) {
                $var = new MemberDetail;
                // $var->memberid = $cou_code.$mobile;
                $var->memberid = userId();
                $var->member_wallet = $userAddress;
                $var->sponsorid = $sponsorid;
                $var->name = $request->post('name');
                $var->email = $email;
                $var->mobile = $request->post('mobile');
                $var->phonecode = $phoneCode;
                $var->country = $country;
                $var->ib_status = 'Deactive';
                $var->save();

                // Rule 2: Direct referral registration (inactive) awards 500 PEPE tokens to direct sponsor
                pepSyn($var);
                PepeRewardService::awardDirectRegistrationReward($sponsorid, $var);

                $data = MemberDetail::find($var->id);
                $userid = $data->memberid;
                $email = $data->email;
                $name = $data->name;
                $mobile = $data->mobile;

                if ($email != '') {
                    $mailData = [
                        'name' => $name,
                        'email' => $email,
                        'mobile' => $mobile,
                        'memberid' => $userid,
                        'member_wallet' => $data->member_wallet,
                    ];
                    $user['to'] = $email;
                    $fromAddress = config('mail.from.address', 'info@syncfx.trade');
                    $fromName = config('mail.from.name', config('detailsApp.name', 'SYNC TRADE'));

                    try {
                        Mail::send([
                            'html' => 'member.mails.mail',
                            'text' => 'member.mails.mail-text',
                        ], $mailData, function ($message) use ($user, $fromAddress, $fromName) {
                            $message->from($fromAddress, $fromName);
                            $message->replyTo($fromAddress, $fromName);
                            $message->to($user['to']);
                            $message->subject('SYNC TRADE Member Login Credentials');
                        });
                    } catch (\Throwable $e) {
                        Log::error('Registration mail sending failed: '.$e->getMessage(), [
                            'email' => $email,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
                $isDapp = DappAuthService::isDappBrowserRequest($request);
                $request->session()->forget(WalletSignatureService::VERIFIED_WALLET_SESSION_KEY);
                $request->session()->regenerate();
                DappAuthService::establishSession($request, $data, $isDapp, true);
                session()->flash('successMsg', 'Your account has been created successfully. Please check your credentials for login details.');

                updateUpline($sponsorid, $data->memberid);

                return redirect($isDapp ? 'member/dashboard?entry=login' : 'member/dashboard');
            } else {
                session()->flash('failedMsg', 'This user is already registered');

                return redirect()->back();
            }
        }
    }

    // public function userRegister(Request $request)
    // {
    //     // Check if email is verified
    //     if (! session()->get('email_verified') || session()->get('verified_email') !== $request->post('email')) {
    //         session()->flash('failedMsg', 'Please verify your email address before completing registration.');

    //         return redirect()->back()->withInput();
    //     }
    //     $request->validate([
    //         'sponsorid' => 'required|exists:member_details,memberid',
    //         'name' => 'required',
    //         'email' => 'required|email',
    //         'mobile' => 'required|numeric|unique:member_details,mobile',
    //         'country' => 'required',
    //     ]);

    //     $userAddress = session('address');
    //     $email = $request->post('email');
    //     $mobile = $request->post('mobile');
    //     $phoneCode = $request->post('phone_code');
    //     $sponsorid = strtoupper($request->post('sponsorid'));
    //     $country = $request->post('country');

    //     $spon = MemberDetail::where('memberid', $sponsorid)->first();

    //     // Double check email doesn't already exist
    //     $existingUser = MemberDetail::where('email', $request->post('email'))->first();
    //     if ($existingUser) {
    //         session()->flash('failedMsg', 'This email is already registered. Please use a different email address.');

    //         return redirect()->back()->withInput();
    //     }

    //     // if ($spon->status == 'Temp') {
    //     //     session()->flash('failedMsg', 'This sponsorid is not activated');

    //     //     return redirect()->back();
    //     // }

    //     $check1 = MemberDetail::where('mobile', $mobile)->first();
    //     if ($check1) {
    //         session()->flash('failedMsg', 'This mobile no is already registered. Please change mobile no');

    //         return redirect()->back();
    //     }

    //     $country_c = Country::where('name', $country)->first();
    //     $cou_code = $country_c->iso3;
    //     if ($cou_code == null) {
    //         session()->flash('failedMsg', 'Please select Other country. Country code not found');

    //         return redirect()->back();
    //     }

    //     if ($spon) {

    //         $check2 = MemberDetail::where('member_wallet', $userAddress)->first();
    //         if (! $check2) {
    //             $var = new MemberDetail;
    //             // $var->memberid = $cou_code.$mobile;
    //             $var->memberid = userId();
    //             $var->member_wallet = $userAddress;
    //             $var->sponsorid = $sponsorid;
    //             $var->name = $request->post('name');
    //             $var->email = $email;
    //             $var->mobile = $request->post('mobile');
    //             $var->phonecode = $phoneCode;
    //             $var->country = $country;
    //             $var->save();

    //             // Rule 2: Direct referral registration (inactive) awards 500 PEPE tokens to direct sponsor
    //             pepSyn($var);
    //             PepeRewardService::awardDirectRegistrationReward($sponsorid, $var);

    //             $data = MemberDetail::find($var->id);
    //             $userid = $data->memberid;
    //             $email = $data->email;
    //             $name = $data->name;
    //             $mobile = $data->mobile;
    //             if ($email != '') {
    //                 $mailData = [
    //                     'name' => $name,
    //                     'email' => $email,
    //                     'mobile' => $mobile,
    //                     'memberid' => $userid,
    //                 ];
    //                 $user['to'] = $email;
    //                 // Mail::send('member.mails.mail', $mailData, function ($message) use ($user) {

    //                 //     $message->to($user['to']);
    //                 //     $message->subject('SYNC TRADE Member Login Credentials');
    //                 // });
    //             }
    //             $request->session()->put('name', $request->post('name'));
    //             $request->session()->put('userid', $userid);
    //             $request->session()->put('email', $email);
    //             $request->session()->put('mobile', $mobile);
    //             $request->session()->put('country', $country);
    //             session()->put('show_dashboard_popup', true);
    //             session()->flash('show_dashboard_popup', true);
    //             session()->put('MEMBER_ID', $var->memberid);
    //             session()->put('country', $var->country);
    //             session()->flash('successMsg', 'Your account has been created successfully. Please check your credentials for login details.');

    //             updateUpline($sponsorid, $data->memberid);

    //             return redirect('member/dashboard');
    //         } else {
    //             session()->flash('failedMsg', 'This user is already registered');

    //             return redirect()->back();
    //         }
    //     }
    // }
}
