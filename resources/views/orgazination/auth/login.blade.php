<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organization Login</title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        body {
            font-family: Inter, ui-sans-serif, system-ui, -apple-system,
            BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
    </style>
</head>

<body class="min-h-screen bg-black flex items-center justify-center p-1">

<div class="w-full min-h-[calc(100vh-8px)] max-h-[calc(100vh-8px)]
            bg-white rounded-md overflow-hidden flex">

    <!-- ================================================= -->
    <!-- LEFT SIDE -->
    <!-- ================================================= -->

    <div class="w-[44%] bg-white flex flex-col">

        <!-- Logo -->
        <div class="px-20 pt-9">

            <div class="flex items-center gap-2">

                <div class="w-7 h-7 rounded-lg bg-[#241078]
                            flex items-center justify-center">

                    <span class="text-white text-sm font-bold">
                        i
                    </span>

                </div>

                <span class="text-[#241078] text-lg font-bold">
                    izisol
                </span>

            </div>

        </div>


        <!-- Login Content -->
        <div class="flex-1 flex items-center px-20 pb-10">

            <div class="w-full max-w-[390px]">

                <!-- Small title -->
                <p class="text-[#37306f] text-sm font-medium mb-3">
                    Platform for organizations
                </p>


                <!-- Main title -->
                <h1 class="text-[32px] leading-[1.08]
                           font-bold tracking-tight
                           text-[#111827] mb-4">

                    Sign in to your<br>
                    organization account

                </h1>


                <!-- Description -->
                <p class="text-[14px] leading-6
                          text-gray-500
                          max-w-[360px] mb-8">

                    Sign in to your account to manage your
                    logistics business.

                </p>


                <!-- Email -->
                <div class="mb-5">

                    <label class="block text-sm font-medium
                                  text-[#25253b] mb-2">

                        Email address

                    </label>


                    <input
                        type="email"
                        placeholder="name@company.com"
                        class="w-full h-11 px-4 rounded-xl
                               border border-gray-200
                               shadow-sm outline-none
                               text-sm text-gray-700
                               placeholder:text-gray-400
                               focus:border-[#2b0b9e]
                               focus:ring-2 focus:ring-[#2b0b9e]/10
                               transition"
                    >

                </div>


                <!-- Password -->
                <div class="mb-5">

                    <div class="flex items-center justify-between mb-2">

                        <label class="block text-sm font-medium
                                      text-[#25253b]">

                            Password

                        </label>


                        <a
                            href="#"
                            class="text-xs text-[#35248f]
                                   hover:underline">

                            Forgot password?

                        </a>

                    </div>


                    <div class="relative">

                        <input
                            id="password"
                            type="password"
                            placeholder="Enter your password"
                            class="w-full h-11 px-4 pr-12 rounded-xl
                                   border border-gray-200
                                   shadow-sm outline-none
                                   text-sm text-gray-700
                                   placeholder:text-gray-400
                                   focus:border-[#2b0b9e]
                                   focus:ring-2 focus:ring-[#2b0b9e]/10
                                   transition"
                        >


                        <button
                            type="button"
                            onclick="togglePassword()"
                            class="absolute right-4 top-1/2
                                   -translate-y-1/2
                                   text-gray-400
                                   hover:text-gray-600">

                            <i
                                id="eyeIcon"
                                data-lucide="eye-off"
                                class="w-[18px] h-[18px]">
                            </i>

                        </button>

                    </div>

                </div>


                <!-- Login Button -->
                <button
                    id="loginButton"
                    class="w-full h-11 rounded-xl
                           bg-[#250a91]
                           hover:bg-[#1f0878]
                           !text-white
                           text-sm font-semibold
                           shadow-[0_5px_12px_rgba(37,10,145,0.25)]
                           transition duration-200">

                    Sign in

                </button>


                <!-- Register -->
                <div class="text-center mt-5">

                    <span class="text-sm text-gray-500">
                        Don't have an account?
                    </span>

                    <a
                        href="{{ route('organization.register') }}"
                        class="text-sm font-semibold
                               text-[#2f188d]
                               hover:underline ml-1">

                        Create account

                    </a>

                </div>

            </div>

        </div>


        <!-- Copyright -->
        <div class="px-20 pb-9">

            <p class="text-[11px] text-gray-400">
                © 2026 izisol. All rights reserved.
            </p>

        </div>

    </div>


    <!-- ================================================= -->
    <!-- RIGHT SIDE -->
    <!-- ================================================= -->

    <div
        class="relative w-[56%] overflow-hidden
               bg-gradient-to-br from-[#30148d]
               via-[#29117d] to-[#1d0c5e]">


        <!-- ================= DECORATIVE CIRCLES ================= -->

        <div
            class="absolute -top-[230px] -right-[170px]
                   w-[430px] h-[430px]
                   rounded-full
                   border border-white/10">
        </div>


        <div
            class="absolute -top-[145px] -right-[80px]
                   w-[285px] h-[285px]
                   rounded-full
                   border border-white/10">
        </div>


        <div
            class="absolute -top-[85px] -right-[15px]
                   w-[170px] h-[170px]
                   rounded-full
                   border border-white/10">
        </div>


        <!-- Green Dot -->
        <div
            class="absolute top-[153px] right-[91px]
                   w-6 h-6 rounded-full
                   bg-green-500/20
                   flex items-center justify-center">

            <div class="w-2.5 h-2.5 rounded-full bg-green-400">
            </div>

        </div>


        <!-- Bottom Decoration -->
        <div
            class="absolute -bottom-[180px] -left-[90px]
                   w-[330px] h-[330px]
                   rounded-full
                   border border-white/10">
        </div>


        <div
            class="absolute -bottom-[120px] -left-[30px]
                   w-[220px] h-[220px]
                   rounded-full
                   border border-white/10">
        </div>


        <!-- ================================================= -->
        <!-- RIGHT CONTENT -->
        <!-- ================================================= -->

        <div class="relative z-10 h-full px-[86px] pt-[50px]">


            <!-- Logo -->
            <div class="flex items-center gap-2 mb-[67px]">

                <div
                    class="w-7 h-7 rounded-lg
                           bg-white
                           flex items-center justify-center">

                    <span class="text-[#2c117f] text-sm font-bold">
                        i
                    </span>

                </div>


                <span class="!text-white text-lg font-bold">
                    izisol
                </span>

            </div>


            <!-- Main Text -->
            <div class="max-w-[550px]">


                <!-- Small Heading -->
                <p
                    class="text-[13px]
                           tracking-[3px]
                           font-medium
                           !text-white/45
                           uppercase
                           mb-5">

                    The new generation of freight transport

                </p>


                <!-- Main Heading -->
                <h2
                    class="text-[50px]
                           leading-[1.2]
                           font-bold
                           tracking-tight
                           !text-white
                           mb-6">

                    Connect your cargo<br>
                    with reliable<br>
                    drivers

                </h2>


                <!-- Description -->
                <p
                    class="text-[15px]
                           leading-6
                           !text-white/50
                           max-w-[520px]">

                    Manage your logistics operations in one place.
                    A fast, transparent and reliable network
                    built for you.

                </p>


                <!-- ================================================= -->
                <!-- FEATURES -->
                <!-- ================================================= -->

                <div class="mt-10 space-y-4">


                    <!-- Feature 1 -->
                    <div class="flex items-center gap-4">

                        <div
                            class="w-9 h-9 rounded-xl
                                   bg-white/10
                                   border border-white/5
                                   flex items-center justify-center">

                            <i
                                data-lucide="circle-check"
                                class="w-[18px] h-[18px]
                                       !text-white/70">
                            </i>

                        </div>


                        <span class="text-sm !text-white/60">

                            Verified drivers

                        </span>

                    </div>


                    <!-- Feature 2 -->
                    <div class="flex items-center gap-4">

                        <div
                            class="w-9 h-9 rounded-xl
                                   bg-white/10
                                   border border-white/5
                                   flex items-center justify-center">

                            <i
                                data-lucide="route"
                                class="w-[18px] h-[18px]
                                       !text-white/70">
                            </i>

                        </div>


                        <span class="text-sm !text-white/60">

                            Real-time cargo tracking

                        </span>

                    </div>


                    <!-- Feature 3 -->
                    <div class="flex items-center gap-4">

                        <div
                            class="w-9 h-9 rounded-xl
                                   bg-white/10
                                   border border-white/5
                                   flex items-center justify-center">

                            <i
                                data-lucide="shield-check"
                                class="w-[18px] h-[18px]
                                       !text-white/70">
                            </i>

                        </div>


                        <span class="text-sm !text-white/60">

                            Secure payments

                        </span>

                    </div>

                </div>

            </div>

        </div>


        <!-- ================================================= -->
        <!-- PARTNERS STATISTIC -->
        <!-- ================================================= -->

        <div
            class="absolute bottom-10 right-10 z-20
                   w-[166px] h-[78px]
                   rounded-2xl
                   bg-white/[0.06]
                   border border-white/10
                   backdrop-blur-sm
                   px-5 py-4">


            <p class="text-[11px] !text-white/35 mb-1">

                Partners on platform

            </p>


            <div
                class="text-[22px]
                       leading-none
                       font-bold
                       !text-white">

                2,400<span class="text-green-400">+</span>

            </div>

        </div>

    </div>

</div>


<!-- ================================================= -->
<!-- PASSWORD TOGGLE -->
<!-- ================================================= -->

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

</body>
</html>
