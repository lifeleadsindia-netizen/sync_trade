<!DOCTYPE html>
<html lang="en" class="h-full">

<head>
    <!-- Title -->
    <title>Create Account | {{ config('detailsApp.name') }}</title>

    <!-- Meta Tags -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="author" content="{{ config('detailsApp.name') }}">
    <meta name="robots" content="index, follow">
    <meta name="description" content="Register your Web3 account on {{ config('detailsApp.name') }}.">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Favicons -->
    <link rel="icon" type="image/png" href="{{ asset('logo/favicon/favicon-96x96.png') }}" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="{{ asset('logo/favicon/favicon.svg') }}" />
    <link rel="shortcut icon" href="{{ asset('logo/favicon/favicon.ico') }}" />
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('logo/favicon/apple-touch-icon.png') }}" />
    <link rel="manifest" href="{{ asset('logo/favicon/site.webmanifest') }}" />

    <!-- Google Fonts & FontAwesome -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Legacy Vendor CSS -->
    <link href="{{ asset('uassets/vendor/bootstrap-select/dist/css/bootstrap-select.min.css') }}" rel="stylesheet">
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="{{ asset('uassets/vendor/sweetalert2/dist/sweetalert2.min.css') }}">

    <!-- Custom Authentication Theme CSS -->
    <link rel="stylesheet" href="{{ asset('uassets/css/member-auth.css') }}">
</head>

<body class="auth-page-bg antialiased selection:bg-[#F59E0B] selection:text-black">

    <!-- Ambient Lighting & Network Overlay -->
    <div class="auth-bg-ambient">
        <div class="auth-grid-overlay"></div>
    </div>

    <div class="min-h-screen flex flex-col lg:flex-row relative z-10 overflow-x-hidden">

        <!-- LEFT PANEL: Web3 Platform Showcase (Desktop 50%) -->
        <div class="hidden lg:flex lg:w-1/2 left-brand-panel p-12 lg:p-16 flex-col justify-between">

            <!-- Top Header / Brand Logo -->
            <div class="flex items-center justify-between mb-5">
                <a href="{{ url('/') }}" class="flex items-center gap-3 group">
                    <img style="height: 7.5rem;" src="{{ asset('logo/name-logo.png') }}"
                        alt="{{ config('detailsApp.name') }}"
                        class="h-12 w-auto object-contain transition-transform group-hover:scale-105">
                </a>
                <div class="brand-badge">
                    <span class="cyan-dot cyan-dot-pulse"></span>
                    <span>BSC Network Connected</span>
                </div>
            </div>

            <!-- Center Content: Platform Visual & Steps (Matching Frontend Index) -->
            <div class="mt-12 mb-auto py-4 max-w-xl">
                <div class="brand-badge mb-4">
                    <i class="fa-solid fa-user-plus text-[#F59E0B]"></i>
                    <span>Multi-Chain Onboarding Protocol</span>
                </div>

                <h1 class="text-4xl lg:text-5xl font-extrabold tracking-tight text-white leading-tight mb-6">
                    Join The Multi-Chain <br />
                    <span class="gradient-text">
                        Crypto Portal
                    </span>
                </h1>

                <p class="text-[#98A2C3] text-base leading-relaxed mb-8">
                    Connect your Web3 crypto wallet to create your member profile, access 100+ blockchains, and start
                    earning multi-tier staking &amp; referral rewards.
                </p>

                <!-- Onboarding Step Highlights -->
                <div class="space-y-4 mb-8">
                    <div class="left-stat-card flex items-start gap-4">
                        <div
                            class="w-8 h-8 rounded-xl bg-[#F59E0B]/20 text-[#F59E0B] flex items-center justify-center font-bold text-sm shrink-0 border border-[#F59E0B]/30">
                            1</div>
                        <div>
                            <div class="text-sm font-bold text-white">Web3 Wallet Bound</div>
                            <div class="text-xs text-[#98A2C3] mt-0.5">Your connected wallet address is bound to your
                                account profile securely on-chain.</div>
                        </div>
                    </div>
                    <div class="left-stat-card flex items-start gap-4">
                        <div
                            class="w-8 h-8 rounded-xl bg-[#EF4444]/20 text-[#EF4444] flex items-center justify-center font-bold text-sm shrink-0 border border-[#EF4444]/30">
                            2</div>
                        <div>
                            <div class="text-sm font-bold text-white">Instant Email Authentication</div>
                            <div class="text-xs text-[#98A2C3] mt-0.5">Verify your email via 6-digit OTP to enable 2FA
                                protection.</div>
                        </div>
                    </div>
                </div>

                <!-- Trust Badges -->
                <div class="flex items-center gap-6 text-[#98A2C3] text-xs font-medium">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-shield-halved text-[#10B981]"></i>
                        <span>Protected Registration</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-key text-[#F59E0B]"></i>
                        <span>Zero Password Risk</span>
                    </div>
                </div>
            </div>

            <!-- Bottom Footer Text -->
            <div class="text-xs text-[#6F7A9B] flex items-center justify-between border-t border-white/10 pt-6">
                <span>&copy; {{ date('Y') }} {{ config('detailsApp.name') }}. All Rights Reserved.</span>
                <span class="flex items-center gap-1.5 text-[#98A2C3]">
                    <span class="w-2 h-2 rounded-full bg-[#10B981]"></span> Live Node Active
                </span>
            </div>
        </div>

        <!-- RIGHT PANEL: Registration Form Card (50%) -->
        <div class="w-full lg:w-1/2 flex items-center justify-center p-4 sm:p-8 lg:p-12">

            <div class="w-full max-w-lg">

                <!-- Mobile Brand Header -->
                <div class="lg:hidden text-center mb-6 sm:mb-8">
                    <img style="height: 5.5rem;" src="{{ asset('logo/name-logo.png') }}"
                        alt="{{ config('detailsApp.name') }}" class="h-10 sm:h-12 mx-auto mb-2 sm:mb-3 object-contain">
                    <!--<h2 class="text-xl sm:text-2xl font-bold text-white">{{ config('detailsApp.name') }}</h2>-->
                    <p class="text-xs text-[#98A2C3]">Create Account</p>
                </div>

                <!-- Registration Glassmorphic Card -->
                <div class="auth-glass-card p-5 sm:p-8 lg:p-10">
                    <div class="auth-card-top-bar"></div>

                    <!-- Card Header -->
                    <div class="mb-6 text-center sm:text-left">
                        <div class="brand-badge mb-2">
                            <i class="fa-solid fa-user-plus text-[#F59E0B]"></i>
                            <span>New Member Onboarding</span>
                        </div>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                            Create Account
                        </h2>
                        <p class="text-[#98A2C3] text-sm mt-1">
                            Complete your member profile details below.
                        </p>
                    </div>

                    <!-- Connected Wallet & Default BNB Network Status -->
                    @php
                        $initialWallet = $walletAddress;
                    @endphp
                    <div class="mb-6 space-y-3">
                        <div
                            class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/10 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 overflow-hidden">
                                <div
                                    class="w-8 h-8 rounded-full bg-[#F59E0B]/20 text-[#F59E0B] flex items-center justify-center text-xs shrink-0 border border-[#F59E0B]/30">
                                    <i class="fa-solid fa-wallet"></i>
                                </div>
                                <div class="overflow-hidden">
                                    <div class="text-[10px] uppercase font-bold tracking-wider text-[#98A2C3]">
                                        Connected Wallet Address</div>
                                    <div class="text-xs font-mono font-bold text-white truncate"
                                        id="connectedWalletDisplay">
                                        {{ $initialWallet ?: 'Detecting DApp wallet...' }}
                                    </div>
                                </div>
                            </div>
                            <button type="button"
                                class="px-3 py-1 rounded-xl {{ $initialWallet ? 'bg-[#10B981]/20 border-[#10B981]/40 text-[#10B981]' : 'bg-[#F59E0B]/20 border-[#F59E0B]/40 text-[#F59E0B]' }} border text-xs font-bold shrink-0"
                                id="nav-forget-tab" onclick="connectDappOnRegister(true)">
                                @if ($initialWallet)
                                    Connected <i class="fa-solid fa-circle-check text-[10px] ml-1"></i>
                                @else
                                    Connecting <i class="fa-solid fa-spinner fa-spin text-[10px] ml-1"></i>
                                @endif
                            </button>
                        </div>

                        <!-- Default Network Selection: BNB Smart Chain -->
                        <div
                            class="p-3 rounded-2xl bg-white/[0.03] border border-[#F59E0B]/30 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div
                                    class="w-8 h-8 rounded-full bg-[#F59E0B]/20 text-[#F59E0B] flex items-center justify-center text-xs shrink-0 border border-[#F59E0B]/35">
                                    <i class="fa-brands fa-bitcoin" style="display:none"></i>
                                    <i class="fa-solid fa-diagram-project"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-[10px] uppercase font-bold tracking-wider text-[#98A2C3]">
                                        Default Network</div>
                                    <input type="hidden" id="networkSelect" name="network" value="56">
                                    <div class="text-xs font-bold text-white truncate">
                                        BNB Smart Chain (BEP-20)
                                    </div>
                                </div>
                            </div>
                            <button type="button" id="bnbNetworkBadge" onclick="switchToBnbNetwork(true)"
                                class="px-3 py-1 rounded-xl bg-[#F59E0B]/20 border border-[#F59E0B]/40 text-[#F59E0B] text-xs font-bold shrink-0">
                                BNB Default <i class="fa-solid fa-shield-halved text-[10px] ml-1"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Alert Messages -->
                    @if (session()->has('failedMsg'))
                        <div class="auth-alert-error mb-6 flex items-start gap-3">
                            <i class="fa-solid fa-circle-exclamation text-red-400 text-base mt-0.5"></i>
                            <div>
                                <span class="font-semibold text-red-200">Registration Warning:</span>
                                <p class="mt-0.5 text-xs text-red-300">{{ session('failedMsg') }}</p>
                            </div>
                        </div>
                    @endif

                    <!-- Main Form (Preserves exact route, method, inputs, and JavaScript element IDs) -->
                    <form action="{{ route('userRegister') }}" method="post" class="space-y-4">
                        @csrf
                        <input type="hidden" name="member_wallet" id="memberWalletInput" value="{{ $initialWallet }}">
                        <input type="hidden" name="is_dapp_browser" id="isDappBrowserInput" value="0">

                        <!-- Sponsor ID Field -->
                        <div>
                            <label for="sponsor"
                                class="block text-xs font-bold text-[#98A2C3] uppercase tracking-wider mb-1.5">
                                Sponsor ID <span class="text-red-400">*</span>
                            </label>
                            <div class="auth-field-wrapper">
                                <i class="fa-solid fa-users auth-input-icon"></i>
                                <input type="text" class="auth-input auth-input-has-icon font-semibold"
                                    id="sponsor" name="sponsorid" placeholder="Enter Referral Id"
                                    value="{{ old('sponsorid', session('sponsorid')) }}">
                            </div>
                            <div class="mt-1" id="sponhtml"></div>
                            @error('sponsorid')
                                <span class="text-xs text-red-400 font-semibold mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- No Sponsor Checkbox -->
                        <!--<div class="flex items-center gap-2 pt-1">-->
                        <!--    <input-->
                        <!--        class="w-4 h-4 rounded text-[#F59E0B] focus:ring-[#F59E0B] bg-white/5 border-white/20 cursor-pointer"-->
                        <!--        type="checkbox" id="noSponsorId">-->
                        <!--    <label class="text-xs text-[#98A2C3] font-medium cursor-pointer" for="noSponsorId">-->
                        <!--        Check box if you do not have a Sponsor ID.-->
                        <!--    </label>-->
                        <!--</div>-->

                        <!-- Full Name Field -->
                        <div>
                            <label class="block text-xs font-bold text-[#98A2C3] uppercase tracking-wider mb-1.5">
                                Full Name <span class="text-red-400">*</span>
                            </label>
                            <div class="auth-field-wrapper">
                                <i class="fa-solid fa-user auth-input-icon"></i>
                                <input type="text" class="auth-input auth-input-has-icon" name="name"
                                    value="{{ old('name') }}" placeholder="Enter Full Name" required>
                            </div>
                            @error('name')
                                <span class="text-xs text-red-400 font-semibold mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Email Address Field -->
                        <div>
                            <label class="block text-xs font-bold text-[#98A2C3] uppercase tracking-wider mb-1.5">
                                Email Address <span class="text-red-400">*</span>
                            </label>
                            <div class="auth-field-wrapper">
                                <i class="fa-solid fa-envelope auth-input-icon"></i>
                                <input type="email" class="auth-input auth-input-has-icon" name="email"
                                    id="userEmail" value="{{ old('email') }}" placeholder="Enter Email Address" required>
                            </div>
                            <div class="mt-1 text-xs" id="emailhtml"></div>
                            {{-- <div class="mt-1 text-xs" style="color: #FF0000; font-size: 14px;">*** Verify Email OTP to continue ***</div> --}}
                            <!--<span style="color: #FF0000; font-size: 14px;">Verify Email OTP to continue</span>-->
                            @error('email')
                                <span class="text-xs text-red-400 font-semibold mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Email OTP Verification Card Section (Preserved exact IDs for JS handler) -->
                        <div class="w-full" id="otpSection" style="display: none;">
                            <div class="p-3.5 sm:p-4 rounded-2xl bg-white/[0.03] border border-[#F59E0B]/30 space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-[#F59E0B] flex items-center gap-1.5">
                                        <i class="fa-solid fa-key"></i> Email OTP Verification
                                    </span>
                                    <span id="timerDisplay" class="text-xs text-amber-400 font-bold"></span>
                                </div>
                                <div class="flex flex-col sm:flex-row gap-2">
                                    <input type="text"
                                        class="w-full sm:flex-1 min-w-0 py-2.5 px-3 rounded-xl border border-white/10 text-center font-mono text-base font-bold tracking-widest text-white bg-white/5 outline-none focus:border-[#F59E0B] transition-all placeholder:tracking-normal placeholder:font-sans placeholder:text-xs placeholder:text-[#6F7A9B]"
                                        placeholder="6-digit OTP" id="otpInput" maxlength="6" inputmode="numeric">
                                    <div class="grid grid-cols-2 sm:flex sm:items-center sm:shrink-0 gap-2"
                                        id="otpBtnGroup">
                                        <button type="button"
                                            class="w-full sm:w-auto py-2.5 px-3.5 sm:px-4 rounded-xl bg-white/10 text-white text-xs font-bold hover:bg-white/20 active:scale-[0.98] transition-all whitespace-nowrap text-center"
                                            id="sendOtpBtn">
                                            Send OTP
                                        </button>
                                        <button type="button"
                                            class="w-full sm:w-auto py-2.5 px-3.5 sm:px-4 rounded-xl bg-[#F59E0B] text-[#08090C] text-xs font-extrabold hover:bg-[#D97706] active:scale-[0.98] transition-all disabled:opacity-40 disabled:pointer-events-none whitespace-nowrap text-center shadow-md shadow-[#F59E0B]/20"
                                            id="verifyOtpBtn" disabled>
                                            Verify
                                        </button>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between text-xs pt-1">
                                    <span class="text-[#98A2C3]">Didn't receive OTP?</span>
                                    <button type="button"
                                        class="text-amber-400 font-bold hover:underline disabled:opacity-40"
                                        id="resendOtpBtn" disabled>
                                        Resend OTP
                                    </button>
                                </div>
                                <div class="text-xs font-medium" id="otpStatus"></div>
                            </div>
                        </div>

                        <!-- Country Selection Field -->
                        <div>
                            <label class="block text-xs font-bold text-[#98A2C3] uppercase tracking-wider mb-1.5">
                                Country <span class="text-red-400">*</span>
                            </label>
                            <div class="auth-field-wrapper">
                                <i class="fa-solid fa-earth-americas auth-input-icon"></i>
                                <select name="country" id="countrySelect" class="auth-input auth-input-has-icon"
                                    required>
                                    <option value="">Select Country</option>
                                    @foreach ($cdata as $country)
                                        <option value="{{ $country['nicename'] }}"
                                            data-phonecode="{{ $country['phonecode'] ?? ($country['phone_code'] ?? ($country['dial_code'] ?? '')) }}"
                                            {{ old('country') == $country['nicename'] ? 'selected' : '' }}>
                                            {{ $country['nicename'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @error('country')
                                <span class="text-xs text-red-400 font-semibold mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Mobile Number Field -->
                        <div>
                            <label class="block text-xs font-bold text-[#98A2C3] uppercase tracking-wider mb-1.5">
                                Mobile Number <span class="text-red-400">*</span>
                            </label>
                            <div
                                class="flex rounded-xl overflow-hidden border border-white/10 focus-within:border-[#F59E0B] focus-within:ring-2 focus-within:ring-[#F59E0B]/20">
                                <input type="text"
                                    class="w-20 py-3 px-3 bg-white/5 border-r border-white/10 text-xs font-bold text-[#F59E0B] text-center outline-none"
                                    name="phone_code" id="phoneCode" value="+" readonly>
                                <input type="text"
                                    class="flex-1 py-3 px-4 text-sm font-medium text-white bg-white/[0.035] outline-none"
                                    name="mobile" id="mobile" value="{{ old('mobile') }}" minlength="4" placeholder="Enter Mobile Number"
                                    required>
                            </div>
                            @error('mobile')
                                <span class="text-xs text-red-400 font-semibold mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Submit Button (Preserved ID approveBtn) -->
                        <div class="pt-3">
                            <button type="submit" id="approveBtn" class="btn-auth-primary">
                                <span>Sign me up</span>
                                <i class="fa-solid fa-arrow-right text-sm"></i>
                            </button>
                        </div>
                    </form>

                    <!-- Footer Link -->
                    <div class="mt-6 pt-4 border-t border-white/10 text-center text-xs text-[#98A2C3]">
                        Already registered?
                        <a href="{{ url('/') }}" class="auth-link">Sign In with Wallet</a>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <!-- Required Vendor & Web3 Scripts (100% Preserved) -->
    <script src="{{ asset('uassets/vendor/global/global.min.js') }}"></script>
    <script src="{{ asset('uassets/vendor/bootstrap-select/dist/js/bootstrap-select.min.js') }}"></script>
    <script src="{{ asset('uassets/js/custom.min.js') }}"></script>
    <script src="{{ asset('uassets/js/dlabnav-init.js') }}"></script>

    <script src="{{ asset('uassets/js/show-password.js') }}"></script>
    <script src="https://code.jquery.com/jquery-3.6.1.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        if (typeof Swal === 'undefined') {
            document.write('<script src="{{ asset('uassets/vendor/sweetalert2/dist/sweetalert2.min.js') }}"><\/script>');
        }
    </script>

    <script>
        $(document).ready(function() {
            const $countrySelect = $('#countrySelect');
            const $phoneCode = $('#phoneCode');

            const updatePhoneCode = function() {
                const code = $countrySelect.find('option:selected').data('phonecode');
                $phoneCode.val(code ? '+' + code : '+');
            };

            $countrySelect.on('change', updatePhoneCode);
            updatePhoneCode();
        })
    </script>
    <script>
        let emailVerified = {{ session('email_verified') && session('verified_email') ? 'true' : 'false' }};
        let timer = null;
        let countdown = 60;
        const rootSponsorId = @json($rootSponsorId ?? '');

        function showVerifyEmailPopup() {
            // Ensure OTP section is visible for user to enter/verify OTP
            $('#otpSection').slideDown();
            $('#otpBtnGroup').show();
            if (!emailVerified) {
                if (!$('#sendOtpBtn').is(':visible')) {
                    $('#sendOtpBtn').show().prop('disabled', false);
                }
            }

            var emailVal = $.trim($('#userEmail').val());
            if (!emailVal || !isValidEmail(emailVal)) {
                $('#userEmail').focus();
            } else if (!emailVerified && $('#otpInput').val().length !== 6) {
                $('#otpInput').focus();
            }

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Verify E-Mail OTP to continue.',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#F59E0B'
                });
            } else {
                alert('Verify E-Mail OTP to continue.');
            }
        }

        function checkFormValidity() {
            // Button is kept enabled so clicking without email verification triggers the error popup
        }

        $(document).ready(function() {
            if (emailVerified) {
                $('#emailhtml').html('<span class="text-[#10B981] font-bold">✓ Email verified</span>');
            }

            // Reset verification if user changes their email address
            $('#userEmail').on('input', function() {
                if (emailVerified) {
                    emailVerified = false;
                    $('#emailhtml').html('');
                    $('#otpSection').show();
                    $('#otpBtnGroup').show();
                    $('#sendOtpBtn').show().prop('disabled', false).html('Send OTP');
                    $('#resendOtpBtn').show().prop('disabled', true);
                    $('#verifyOtpBtn').show().prop('disabled', true).html('Verify');
                    $('#otpInput').prop('disabled', false).val('');
                    $('#otpStatus').html(
                        '<span class="text-amber-400 font-semibold">Email changed. Please verify OTP again.</span>'
                    );
                }
            });

            // Click handler on "Sign me up" button
            $('#approveBtn').on('click', function(e) {
                if (!emailVerified) {
                    e.preventDefault();
                    e.stopPropagation();
                    showVerifyEmailPopup();
                    return false;
                }
            });
            checkFormValidity();

            $('#sponsor, #noSponsorId, input[name="name"], #userEmail, #countrySelect, #mobile').on(
                'input change blur keyup',
                function() {
                    checkFormValidity();
                });

            function toggleRootSponsor() {
                if ($('#noSponsorId').is(':checked')) {
                    if (rootSponsorId !== '') {
                        $('#sponsor').val(rootSponsorId).prop('readonly', true);
                        $('#sponhtml').html(
                            '<span class="text-xs text-[#10B981] font-bold block mt-1"><i class="fa-solid fa-circle-check"></i> Root sponsor ID selected.</span>'
                        );
                    } else {
                        $('#noSponsorId').prop('checked', false);
                        $('#sponhtml').html(
                            '<span class="text-xs text-red-400 font-semibold block mt-1">Root sponsor ID not available.</span>'
                        );
                    }
                } else {
                    $('#sponsor').prop('readonly', false);
                    $('#sponhtml').html('');
                }
                checkFormValidity();
            }

            $('#noSponsorId').on('change', function() {
                toggleRootSponsor();
            });

            // Existing sponsor validation
            $('#sponsor').on('input', function() {
                if ($('#noSponsorId').is(':checked')) {
                    return;
                }
                var sponsor = $(this).val();
                if (sponsor.length == 0) {
                    $('#sponhtml').html('');
                }
                $.ajax({
                    url: '{{ url('/getSponname') }}',
                    type: 'POST',
                    data: {
                        'sponsorid': sponsor,
                        _token: '{{ csrf_token() }}',
                    },
                    success: function(response) {
                        $('#sponhtml').html(response['data']);
                    }
                });
                checkFormValidity();
            });

            // Show OTP section on email input focus
            $('#userEmail').on('focus', function() {
                if (!emailVerified) {
                    $('#otpSection').show();
                    $('#otpBtnGroup').show();
                    $('#sendOtpBtn').show().prop('disabled', false);
                    $('#resendOtpBtn').show().prop('disabled', true);
                    $('#verifyOtpBtn').show().prop('disabled', true);
                    $('#otpInput').prop('disabled', false).val('');
                    $('#otpStatus').html('');
                }
                checkFormValidity();
            });

            // Email input handler
            $('#userEmail').on('blur', function() {
                var email = $(this).val();
                if (email && isValidEmail(email)) {
                    $('#otpSection').show();
                    if (!emailVerified) {
                        $('#otpBtnGroup').show();
                        $('#sendOtpBtn').show().prop('disabled', false);
                        $('#resendOtpBtn').show().prop('disabled', true);
                        $('#verifyOtpBtn').show().prop('disabled', true);
                        $('#otpInput').prop('disabled', false).val('');
                        $('#otpStatus').html('');
                    }
                } else {
                    if (!emailVerified) {
                        $('#otpSection').hide();
                    }
                }
                checkFormValidity();
            });

            // Send OTP button click handler
            $('#sendOtpBtn').click(function() {
                var email = $('#userEmail').val();
                if (!email || !isValidEmail(email)) {
                    $('#emailhtml').html(
                        '<span class="text-red-400 font-semibold">Please enter a valid email address</span>'
                    );
                    return;
                }

                sendOtp(email);
            });

            // Verify OTP button click handler
            $('#verifyOtpBtn').click(function() {
                var otp = $('#otpInput').val();
                if (otp.length !== 6) {
                    $('#otpStatus').html(
                        '<span class="text-red-400 font-semibold">Please enter a 6-digit OTP</span>');
                    return;
                }
                verifyOtp(otp);
            });

            // OTP input handler
            $('#otpInput').on('input', function() {
                var otp = $(this).val();
                if (otp.length === 6) {
                    $('#verifyOtpBtn').prop('disabled', false);
                } else {
                    $('#verifyOtpBtn').prop('disabled', true);
                }
            });

            // Resend OTP button click handler
            $('#resendOtpBtn').click(function() {
                var email = $('#userEmail').val();
                if (email && isValidEmail(email)) {
                    sendOtp(email);
                }
            });

            // Form submission handler
            $('form').on('submit', function(e) {
                if (!emailVerified) {
                    e.preventDefault();
                    showVerifyEmailPopup();
                    return false;
                }

                $('#approveBtn').prop('disabled', true).html(
                    '<span>Processing...</span><i class="fa-solid fa-spinner fa-spin text-sm"></i>');
            });
        });

        function isValidEmail(email) {
            var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }

        function sendOtp(email) {
            $('#sendOtpBtn').prop('disabled', true).html('Sending...');
            $('#emailhtml').html('<span class="text-[#F59E0B] font-semibold">Sending OTP...</span>');

            $.ajax({
                url: '{{ url('/send_register_otp') }}',
                type: 'POST',
                data: {
                    'email': email,
                    _token: '{{ csrf_token() }}',
                },
                success: function(response) {
                    if (response.code == 1) {
                        $('#emailhtml').html(
                            '<span class="text-[#10B981] font-semibold">OTP sent successfully! Please check your email.</span>'
                        );
                        //' + response.otp + '
                        startTimer();
                        $('#otpStatus').html(
                            '<span class="text-[#10B981] font-semibold">OTP sent! Check your email inbox.</span>'
                        );
                        $('#resendOtpBtn').prop('disabled', true);
                        $('#otpInput').val('').focus();
                        $('#otpText').html(response.otp);
                        $('#verifyOtpBtn').prop('disabled', true);
                    } else {
                        $('#emailhtml').html(response.data);
                        $('#sendOtpBtn').prop('disabled', false).html('Send OTP');
                    }
                },
                error: function(xhr) {
                    let msg = 'Failed to send OTP. Please try again.';
                    if (xhr && xhr.status) {
                        msg += ' (HTTP ' + xhr.status + ')';
                    }
                    $('#emailhtml').html('<span class="text-red-400 font-semibold">' + msg + '</span>');
                    $('#sendOtpBtn').prop('disabled', false).html('Send OTP');
                }
            });
        }

        function verifyOtp(otp) {
            $('#verifyOtpBtn').prop('disabled', true).html('Verifying...');

            $.ajax({
                url: '{{ url('/verify_register_otp') }}',
                type: 'POST',
                data: {
                    'otp': otp,
                    _token: '{{ csrf_token() }}',
                },
                success: function(response) {
                    if (response.code == 1) {
                        $('#otpStatus').html(
                            '<span class="text-[#10B981] font-bold">Email verified successfully!</span>');
                        $('#otpInput').prop('disabled', true);
                        $('#verifyOtpBtn').hide();
                        $('#sendOtpBtn').hide();
                        $('#otpBtnGroup').hide();
                        $('#resendOtpBtn').hide();
                        $('#timerDisplay').html('');
                        emailVerified = true;

                        // Update the main email status
                        $('#emailhtml').html('<span class="text-[#10B981] font-bold">✓ Email verified</span>');
                        checkFormValidity();
                    } else {
                        $('#otpStatus').html(response.data);
                        $('#verifyOtpBtn').prop('disabled', false).html('Verify');
                    }
                },
                error: function(xhr) {
                    let msg = 'Verification failed. Please try again.';
                    if (xhr && xhr.status) {
                        msg += ' (HTTP ' + xhr.status + ')';
                    }
                    $('#otpStatus').html('<span class="text-red-400 font-semibold">' + msg + '</span>');
                    $('#verifyOtpBtn').prop('disabled', false).html('Verify');
                }
            });
        }

        function startTimer() {
            countdown = 60;
            $('#timerDisplay').html('(' + countdown + 's)');
            $('#resendOtpBtn').prop('disabled', true);

            timer = setInterval(function() {
                countdown--;
                if (countdown <= 0) {
                    clearInterval(timer);
                    $('#timerDisplay').html('');
                    $('#resendOtpBtn').prop('disabled', false);
                    $('#sendOtpBtn').prop('disabled', false).html('Send OTP');
                } else {
                    $('#timerDisplay').html('(' + countdown + 's)');
                }
            }, 1000);
        }
    </script>
    <script>
        const BSC_CHAIN = {
            chainId: '0x38',
            chainName: 'BNB Smart Chain',
            nativeCurrency: {
                name: 'BNB',
                symbol: 'BNB',
                decimals: 18
            },
            rpcUrls: ['https://bsc-dataseed.binance.org/'],
            blockExplorerUrls: ['https://bscscan.com/']
        };

@include('frontend.wallet-provider-lookup')

        let dappEip6963 = [];
        window.addEventListener('eip6963:announceProvider', function(e) {
            if (e && e.detail && !dappEip6963.some(p => p.info.uuid === e.detail.info.uuid)) {
                dappEip6963.push(e.detail);
            }
        });
        window.dispatchEvent(new Event('eip6963:requestProvider'));

        function identifyRegisterWallet(provider, info = null) {
            const rdns = String((info && info.rdns) || '').toLowerCase();
            const rawName = String((info && info.name) || '').trim();
            const lowerName = rawName.toLowerCase();

            if (rdns.includes('safepal') || (provider && provider.isSafePal) || lowerName.includes('safepal')) {
                return { key: 'safepal', name: 'SafePal', shortCode: 'SP', icon: (info && info.icon) || '', priority: 1 };
            }
            if (rdns.includes('tokenpocket') || (provider && provider.isTokenPocket) || lowerName.includes('tokenpocket')) {
                return { key: 'tokenpocket', name: 'TokenPocket', shortCode: 'TP', icon: (info && info.icon) || '', priority: 2 };
            }
            if (rdns.includes('trust') || (provider && (provider.isTrust || provider.isTrustWallet)) || lowerName.includes('trust')) {
                return { key: 'trust', name: 'Trust Wallet', shortCode: 'TW', icon: (info && info.icon) || '', priority: 4 };
            }
            if (
                rdns.includes('metamask') ||
                lowerName.includes('metamask') ||
                (provider && provider.isMetaMask && !provider.isTrust && !provider.isTrustWallet && !provider.isSafePal && !provider.isTokenPocket && !provider.isOkxWallet && !provider.isBitKeep)
            ) {
                return { key: 'metamask', name: 'MetaMask', shortCode: 'MM', icon: (info && info.icon) || '', priority: 3 };
            }
            if (rdns.includes('okx') || (provider && provider.isOkxWallet) || lowerName.includes('okx')) {
                return { key: 'okx', name: 'OKX Wallet', shortCode: 'OKX', icon: (info && info.icon) || '', priority: 5 };
            }
            if (rdns.includes('bitget') || rdns.includes('bitkeep') || (provider && provider.isBitKeep) || lowerName.includes('bitget') || lowerName.includes('bitkeep')) {
                return { key: 'bitget', name: 'Bitget Wallet', shortCode: 'BG', icon: (info && info.icon) || '', priority: 6 };
            }

            const fallbackName = rawName || 'Web3 Wallet';
            const fallbackKey = rdns || fallbackName.toLowerCase().replace(/[^a-z0-9]+/g, '-');
            return { key: fallbackKey, name: fallbackName, shortCode: 'W3', icon: (info && info.icon) || '', priority: 99 };
        }

        function detectRegisterWallets() {
            const wallets = [];
            const seenKeys = new Set();
            const seenProviders = new Set();

            function addCandidate(provider, info = null) {
                if (!provider || typeof provider.request !== 'function') return;
                if (seenProviders.has(provider)) return;
                const meta = identifyRegisterWallet(provider, info);
                if (seenKeys.has(meta.key)) return;
                seenProviders.add(provider);
                seenKeys.add(meta.key);
                wallets.push({
                    key: meta.key,
                    name: meta.name,
                    shortCode: meta.shortCode,
                    icon: meta.icon,
                    priority: meta.priority,
                    provider
                });
            }

            for (const detail of dappEip6963) {
                if (detail && detail.provider) addCandidate(detail.provider, detail.info || null);
            }
            if (window.ethereum && Array.isArray(window.ethereum.providers)) {
                for (const p of window.ethereum.providers) addCandidate(p, null);
            }
            for (const [provider, info] of namedWalletProviders()) addCandidate(provider, info);
            if (window.ethereum) addCandidate(window.ethereum, null);

            wallets.sort((a, b) => a.priority - b.priority);
            return wallets;
        }

        function getDappProvider() {
            const wallets = detectRegisterWallets();
            if (!wallets.length) return null;
            try {
                const savedKey = sessionStorage.getItem('st_selected_wallet');
                if (savedKey) {
                    const matched = wallets.find(w => w.key === savedKey);
                    if (matched) return matched.provider;
                }
            } catch (e) {}
            return wallets[0].provider;
        }

        async function waitForRegisterProvider(timeoutMs = 1200) {
            const existing = getDappProvider();
            if (existing) return existing;
            return new Promise(resolve => {
                let settled = false;
                const done = () => {
                    if (settled) return;
                    settled = true;
                    window.removeEventListener('ethereum#initialized', done);
                    clearInterval(poll);
                    clearTimeout(timer);
                    resolve(getDappProvider());
                };
                window.addEventListener('ethereum#initialized', done, { once: true });
                const poll = setInterval(() => {
                    window.dispatchEvent(new Event('eip6963:requestProvider'));
                    if (getDappProvider()) done();
                }, 100);
                const timer = setTimeout(done, timeoutMs);
            });
        }

        function isBscNetworkId(chainId) {
            if (chainId === undefined || chainId === null) return false;
            if (typeof chainId === 'number') return chainId === 56;
            const s = String(chainId).trim().toLowerCase();
            return s === '0x38' || s === '56' || parseInt(s, 16) === 56;
        }

        function setNetworkBadge(isBnb) {
            const badge = document.getElementById('bnbNetworkBadge');
            if (!badge) return;
            if (isBnb) {
                badge.className = 'px-3 py-1 rounded-xl bg-[#10B981]/20 border border-[#10B981]/40 text-[#10B981] text-xs font-bold shrink-0';
                badge.innerHTML = 'BNB Active <i class="fa-solid fa-circle-check text-[10px] ml-1"></i>';
            } else {
                badge.className = 'px-3 py-1 rounded-xl bg-[#F59E0B]/20 border border-[#F59E0B]/40 text-[#F59E0B] text-xs font-bold shrink-0';
                badge.innerHTML = 'Switch to BNB <i class="fa-solid fa-rotate text-[10px] ml-1"></i>';
            }
        }

        async function switchToBnbNetwork(showPromptOnFail = false) {
            const provider = await waitForRegisterProvider(500);
            if (!provider) {
                setNetworkBadge(false);
                return false;
            }
            try {
                const chainId = await provider.request({ method: 'eth_chainId' });
                if (isBscNetworkId(chainId)) {
                    setNetworkBadge(true);
                    return true;
                }
            } catch (e) {}

            try {
                await provider.request({
                    method: 'wallet_switchEthereumChain',
                    params: [{ chainId: BSC_CHAIN.chainId }]
                });
                setNetworkBadge(true);
                return true;
            } catch (sw) {
                const code = sw && (sw.code || (sw.data && sw.data.originalError && sw.data.originalError.code));
                const msg = String((sw && sw.message) || '').toLowerCase();
                if (code === 4902 || msg.includes('unrecognized chain') || msg.includes('not added') || msg.includes('add')) {
                    try {
                        await provider.request({
                            method: 'wallet_addEthereumChain',
                            params: [BSC_CHAIN]
                        });
                        await provider.request({
                            method: 'wallet_switchEthereumChain',
                            params: [{ chainId: BSC_CHAIN.chainId }]
                        });
                        setNetworkBadge(true);
                        return true;
                    } catch (addErr) {}
                }
                setNetworkBadge(false);
                if (showPromptOnFail && typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'info',
                        title: 'Select BNB Smart Chain',
                        text: 'Please choose BNB Smart Chain (BEP-20) in your DApp wallet network switcher.',
                        confirmButtonColor: '#F59E0B'
                    });
                }
                return false;
            }
        }

        function setRegisterWalletUi(address, isConnected) {
            const display = document.getElementById('connectedWalletDisplay');
            const input = document.getElementById('memberWalletInput');
            const btn = document.getElementById('nav-forget-tab');
            if (display && address) display.textContent = address;
            if (input && address) input.value = address;
            if (btn) {
                if (isConnected) {
                    btn.className = 'px-3 py-1 rounded-xl bg-[#10B981]/20 border border-[#10B981]/40 text-[#10B981] text-xs font-bold shrink-0';
                    btn.innerHTML = 'Connected <i class="fa-solid fa-circle-check text-[10px] ml-1"></i>';
                } else {
                    btn.className = 'px-3 py-1 rounded-xl bg-[#F59E0B]/20 border border-[#F59E0B]/40 text-[#F59E0B] text-xs font-bold shrink-0';
                    btn.innerHTML = 'Connect Wallet <i class="fa-solid fa-wallet text-[10px] ml-1"></i>';
                }
            }
        }

        function isRegisterDappBrowser() {
            const provider = getDappProvider();
            if (!provider) return false;
            const ua = navigator.userAgent || '';
            const isMobile = /Android|iPhone|iPad|iPod|Mobile/i.test(ua);
            const isWalletUA = /\b(TrustWallet|MetaMaskMobile|SafePal|TokenPocket|BitKeep|BitgetWallet|OKApp|imToken|CoinbaseWallet|MathWallet)\b|Trust\//i.test(ua);
            return isMobile || isWalletUA;
        }

        function setRegisterDappFlagCookie(enabled) {
            try {
                if (enabled) {
                    document.cookie = 'sync_trade_is_dapp=1; path=/; max-age=31536000; SameSite=Lax';
                } else {
                    document.cookie = 'sync_trade_is_dapp=; path=/; max-age=0; SameSite=Lax';
                }
            } catch (e) {}
            const inputEl = document.getElementById('isDappBrowserInput');
            if (inputEl) inputEl.value = enabled ? '1' : '0';
        }

        let verifiedWallet = @json(strtolower((string) $walletAddress));

@include('frontend.wallet-sign-request')

        /* Proves wallet ownership: the server issues a one-time message and the wallet signs it (no gas). */
        async function signRegisterChallenge(provider, address, dappMode) {
            const res = await fetch("{{ route('walletNonce') }}", {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: new URLSearchParams({ address: address, _token: '{{ csrf_token() }}' })
            });
            if (!res.ok) throw new Error('Could not start wallet verification.');
            const { message } = await res.json();
            const hexMessage = '0x' + Array.from(new TextEncoder().encode(message), b => b.toString(16).padStart(2, '0')).join('');
            const params = [hexMessage, address];
            return dappMode
                ? requestWalletSignature(provider, params)
                : provider.request({ method: 'personal_sign', params });
        }

        let isVerifyingWallet = false;

        /* One verification at a time: a second one would show another popup and cancel the first message. */
        async function syncWalletWithBackend(address, dappMode, provider) {
            if (isVerifyingWallet) return false;
            isVerifyingWallet = true;
            try {
                return await verifyRegisterWallet(address, dappMode, provider);
            } finally {
                isVerifyingWallet = false;
            }
        }

        /* Wallet apps show a popup for a network change, so there it is only done when the user taps the badge. */
        async function refreshNetworkBadge(provider) {
            try {
                setNetworkBadge(isBscNetworkId(await provider.request({ method: 'eth_chainId' })));
            } catch (e) {
                setNetworkBadge(false);
            }
        }

        async function verifyRegisterWallet(address, dappMode, provider) {
            if (verifiedWallet && verifiedWallet === address.toLowerCase()) {
                setRegisterWalletUi(address, true);
                return false;
            }
            const signature = await signRegisterChallenge(provider, address, dappMode);
            const res = await fetch("{{ route('addressValidate') }}", {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: new URLSearchParams({
                    address: address,
                    signature: signature,
                    is_dapp_browser: dappMode ? '1' : '0',
                    _token: '{{ csrf_token() }}'
                })
            });
            const data = await res.json();
            if (!res.ok || data.code < 0) {
                throw new Error(data.message || 'Wallet verification failed.');
            }
            if (data.code === 1) {
                window.location.replace(data.redirect || "{{ url('member/dashboard?entry=login') }}");
                return true;
            }
            verifiedWallet = address.toLowerCase();
            setRegisterWalletUi(address, true);
            return false;
        }

        async function connectRegisterProvider(provider, dappMode, fromUserClick = false) {
            try {
                let accs = [];
                try {
                    accs = await provider.request({ method: 'eth_accounts' });
                } catch (e) {
                    accs = [];
                }
                // Already verified on the previous page: do not ask for permission again.
                if ((!accs || !accs.length) && dappMode && verifiedWallet && !fromUserClick) {
                    accs = [verifiedWallet];
                }
                let connectPopupShown = false;
                if (!accs || !accs.length) {
                    connectPopupShown = true;
                    accs = await provider.request({ method: 'eth_requestAccounts' });
                }
                if (!accs || !accs[0]) {
                    setRegisterWalletUi('', false);
                    return;
                }

                if (dappMode) {
                    await refreshNetworkBadge(provider);
                } else {
                    await switchToBnbNetwork(false);
                }
                // Wallet apps can drop a request sent while their previous popup is still closing.
                if (dappMode && connectPopupShown) await new Promise(resolve => setTimeout(resolve, 1200));
                const redirected = await syncWalletWithBackend(accs[0], dappMode, provider);
                if (!redirected && provider.on && !provider.__stRegisterBound) {
                    provider.__stRegisterBound = true;
                    provider.on('chainChanged', newChainId => setNetworkBadge(isBscNetworkId(newChainId)));
                    provider.on('accountsChanged', newAccs => {
                        if (newAccs && newAccs[0]) {
                            syncWalletWithBackend(newAccs[0], dappMode, provider)
                                .catch(err => console.error('Wallet verification error:', err));
                        }
                    });
                }
            } catch (err) {
                if (!verifiedWallet) setRegisterWalletUi('', false);
                if (fromUserClick && typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Wallet Connection Needed',
                        text: 'Please approve the connection and sign the message inside your Web3 Wallet. No gas fee is charged.',
                        confirmButtonColor: '#F59E0B'
                    });
                }
            }
        }

        function closeRegisterWalletModal() {
            const modal = document.getElementById('registerWalletSelectorModal');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }

        (function bindRegisterWalletModalClose() {
            const modal = document.getElementById('registerWalletSelectorModal');
            if (modal) {
                modal.addEventListener('click', function(e) {
                    if (e.target === modal) {
                        closeRegisterWalletModal();
                    }
                });
            }
        })();

        function getRegisterWalletBrandSvg(key, shortCode = 'W3') {
            switch (key) {
                case 'trust':
                    return '<svg viewBox="0 0 32 32" width="22" height="22" aria-hidden="true"><rect width="32" height="32" rx="8" fill="#0500FF"/><path d="M16 5.5c3.7 3 7.7 2.8 8.7 2.8-.2 9.4-1.3 13.5-8.7 18.2C8.6 21.8 7.5 17.7 7.3 8.3c1 0 5 .2 8.7-2.8z" fill="none" stroke="#FFFFFF" stroke-width="2.2" stroke-linejoin="round"/></svg>';
                case 'metamask':
                    return '<svg viewBox="0 0 32 32" width="22" height="22" aria-hidden="true"><rect width="32" height="32" rx="8" fill="#FFF4EC"/><path d="M25.6 6.2L17.4 12.3l1.5-3.6 6.7-2.5z" fill="#E2761B"/><path d="M6.4 6.2l8.1 6.2-1.4-3.7-6.7-2.5z" fill="#E4761B"/><path d="M22.7 20.6l-2.2 3.3 4.7 1.3 1.3-4.5-3.8-.1zM5.5 20.7l1.3 4.5 4.7-1.3-2.2-3.3-3.8.1z" fill="#E4761B"/><path d="M11.2 14.7l-1.3 2 4.6.2-.2-5-3.1 2.8zm9.6 0l-3.2-2.9-.1 5.1 4.6-.2-1.3-2z" fill="#E4761B"/><path d="M11.5 23.9l2.8-1.4-2.4-1.9-.4 3.3zm6.2-1.4l2.8 1.4-.4-3.3-2.4 1.9z" fill="#D7C1B3"/><path d="M14.3 20.6l.3 1.9h2.8l.3-1.9-1.7-1-1.7 1z" fill="#233447"/></svg>';
                case 'safepal':
                    return '<svg viewBox="0 0 32 32" width="22" height="22" aria-hidden="true"><rect width="32" height="32" rx="8" fill="#4A6CF7"/><path d="M10.2 9.5h11.6v3.4h-7.8l7.8 4.4v5.2H10.2v-3.4h7.8l-7.8-4.4V9.5z" fill="#FFFFFF"/></svg>';
                case 'tokenpocket':
                    return '<svg viewBox="0 0 32 32" width="22" height="22" aria-hidden="true"><rect width="32" height="32" rx="8" fill="#2980FE"/><path d="M8.5 11.2h15v3.2h-5.8v9.4h-3.4v-9.4H8.5v-3.2z" fill="#FFFFFF"/><circle cx="21.5" cy="20.2" r="2.8" fill="#FFFFFF"/></svg>';
                default:
                    return shortCode || 'W3';
            }
        }

        function openRegisterWalletModal(wallets, dappMode, fromUserClick) {
            const modal = document.getElementById('registerWalletSelectorModal');
            const listEl = document.getElementById('registerWalletSelectorList');
            if (!modal || !listEl) return;

            listEl.innerHTML = '';
            wallets.forEach(wallet => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'w-full flex items-center justify-between gap-3 px-4 py-3 rounded-xl bg-white/[0.04] hover:bg-[#F59E0B]/10 border border-white/10 hover:border-[#F59E0B]/50 text-white text-sm font-bold transition';
                btn.innerHTML = `
                    <span class="flex items-center gap-3 min-w-0">
                        <span class="w-8 h-8 rounded-lg bg-[#F59E0B]/15 border border-[#F59E0B]/30 text-[#F59E0B] flex items-center justify-center text-xs font-extrabold shrink-0 overflow-hidden">
                            ${wallet.icon ? `<img src="${wallet.icon}" alt="${wallet.name}" class="w-5 h-5 object-contain">` : getRegisterWalletBrandSvg(wallet.key, wallet.shortCode)}
                        </span>
                        <span class="truncate">${wallet.name}</span>
                    </span>
                    <span class="text-xs text-[#98A2C3] shrink-0">Connect →</span>
                `;
                btn.addEventListener('click', () => {
                    closeRegisterWalletModal();
                    try {
                        sessionStorage.setItem('st_selected_wallet', wallet.key);
                    } catch (e) {}
                    connectRegisterProvider(wallet.provider, dappMode, fromUserClick);
                });
                listEl.appendChild(btn);
            });

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        async function connectDappOnRegister(fromUserClick = false) {
            // A tap while the wallet still owes a signature repeats that request instead of starting a second login.
            if (fromUserClick && resendWalletSignature()) return;
            await waitForRegisterProvider(isMobileBrowser() ? (fromUserClick ? walletWaitMs() : 10000) : (fromUserClick ? 400 : 1200));
            const wallets = detectRegisterWallets();
            const dappMode = isRegisterDappBrowser();
            setRegisterDappFlagCookie(dappMode);

            if (!wallets.length) {
                const existingAddr = document.getElementById('memberWalletInput')?.value;
                if (!existingAddr) {
                    const display = document.getElementById('connectedWalletDisplay');
                    if (display) display.textContent = 'Open this link in Wallet DApp Browser';
                    setRegisterWalletUi('', false);
                }
                return;
            }

            if (!fromUserClick && !dappMode) {
                return;
            }

            if (wallets.length === 1) {
                try {
                    sessionStorage.setItem('st_selected_wallet', wallets[0].key);
                } catch (e) {}
                await connectRegisterProvider(wallets[0].provider, dappMode, fromUserClick);
                return;
            }

            // Inside a wallet's own browser every injected provider belongs to that wallet, so never ask again.
            if (dappMode) {
                const own = wallets.find(w => w.provider === window.ethereum) || wallets[0];
                await connectRegisterProvider(own.provider, dappMode, fromUserClick);
                return;
            }

            if (!fromUserClick) {
                try {
                    const savedKey = sessionStorage.getItem('st_selected_wallet');
                    const matched = savedKey ? wallets.find(w => w.key === savedKey) : null;
                    if (matched) {
                        await connectRegisterProvider(matched.provider, dappMode, false);
                        return;
                    }
                } catch (e) {}
            }

            openRegisterWalletModal(wallets, dappMode, fromUserClick);
        }

        document.addEventListener('DOMContentLoaded', function() {
            connectDappOnRegister(false);
        });
    </script>
    <!-- Register Multi-Wallet Selector Modal -->
    <div id="registerWalletSelectorModal"
        class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/80 backdrop-blur-sm">
        <div class="w-full max-w-sm rounded-2xl p-6 bg-[#101217] border border-[#F59E0B]/35 shadow-2xl text-center">
            <div
                class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#F59E0B]/15 border border-[#F59E0B]/30 text-[#F59E0B] text-[11px] font-bold mb-3">
                <span class="w-2 h-2 rounded-full bg-[#10B981]"></span>
                BNB Smart Chain (Default)
            </div>
            <h3 class="text-lg font-bold text-white mb-1">Select Wallet</h3>
            <p class="text-xs text-[#98A2C3] mb-4">Multiple Web3 wallets detected. Choose a wallet to connect on BNB Smart Chain.</p>
            <div id="registerWalletSelectorList" class="space-y-2.5 text-left mb-4"></div>
            <button type="button" onclick="closeRegisterWalletModal()"
                class="text-xs font-semibold text-[#98A2C3] hover:text-white transition">
                Cancel
            </button>
        </div>
    </div>
</body>

</html>
