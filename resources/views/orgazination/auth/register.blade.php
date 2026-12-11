<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Organization Account</title>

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

<div class="w-full h-[calc(100vh-8px)]
            bg-white rounded-md overflow-hidden flex">


    <!-- ================================================= -->
    <!-- LEFT SIDE -->
    <!-- ================================================= -->

    <div class="w-[44%] bg-white flex flex-col">


        <!-- ================= LOGO ================= -->

        <div class="px-20 pt-7">

            <div class="flex items-center gap-2">

                <div
                    class="w-7 h-7 rounded-lg
                           bg-[#241078]
                           flex items-center justify-center">

                    <span class="text-white text-sm font-bold">
                        i
                    </span>

                </div>

                <span class="text-[#241078]
                             text-lg
                             font-bold">

                    izisol

                </span>

            </div>

        </div>


        <!-- ================= FORM ================= -->

        <div class="flex-1 flex items-center
                    px-20 py-2">

            <div class="w-full max-w-[390px]">


                <!-- Small title -->

                <p class="text-[#37306f]
                          text-xs
                          font-medium
                          mb-2">

                    New partner

                </p>


                <!-- Title -->

                <h1
                    class="text-[28px]
                           leading-[1.05]
                           font-bold
                           tracking-tight
                           text-[#111827]
                           mb-3">

                    Create your<br>
                    organization account

                </h1>


                <!-- Description -->

                <p
                    class="text-[12px]
                           leading-5
                           text-gray-500
                           max-w-[370px]
                           mb-4">

                    Register your organization and start managing
                    your logistics operations.

                </p>


                <!-- ================================================= -->
                <!-- ORGANIZATION NAME -->
                <!-- ================================================= -->

                <div class="mb-3">

                    <label
                        class="block
                               text-xs
                               font-medium
                               text-[#25253b]
                               mb-1.5">

                        Organization name
                        <span class="text-red-500">*</span>

                    </label>

                    <input
                        id="organizationName"
                        name="name"
                        type="text"
                        placeholder="For example, Atlas Logistics"
                        class="w-full
                               h-9
                               px-3.5
                               rounded-xl
                               border border-gray-200
                               bg-white
                               shadow-sm
                               outline-none
                               text-xs
                               text-gray-700
                               placeholder:text-gray-400
                               focus:border-[#2b0b9e]
                               focus:ring-2
                               focus:ring-[#2b0b9e]/10
                               transition"
                    >

                </div>


                <!-- ================================================= -->
                <!-- TAX ID -->
                <!-- ================================================= -->

                <div class="mb-3">

                    <label
                        class="block
                               text-xs
                               font-medium
                               text-[#25253b]
                               mb-1.5">

                        Tax ID
                        <span class="text-red-500">*</span>

                    </label>

                    <input
                        id="inn"
                        name="inn"
                        type="text"
                        placeholder="9 digit number"
                        class="w-full
                               h-9
                               px-3.5
                               rounded-xl
                               border border-gray-200
                               bg-white
                               shadow-sm
                               outline-none
                               text-xs
                               text-gray-700
                               placeholder:text-gray-400
                               focus:border-[#2b0b9e]
                               focus:ring-2
                               focus:ring-[#2b0b9e]/10
                               transition"
                    >

                    <p class="text-[9px]
                              text-gray-400
                              mt-1">

                        Tax identification number of your organization

                    </p>

                </div>


                <!-- ================================================= -->
                <!-- EMAIL + PHONE -->
                <!-- ================================================= -->

                <div
                    class="grid grid-cols-2
                           gap-3
                           mb-3">


                    <!-- Email -->

                    <div>

                        <label
                            class="block
                                   text-xs
                                   font-medium
                                   text-[#25253b]
                                   mb-1.5">

                            Email
                            <span class="text-red-500">*</span>

                        </label>


                        <div class="relative">

                            <i
                                data-lucide="mail"
                                class="absolute
                                       left-3
                                       top-1/2
                                       -translate-y-1/2
                                       w-3.5
                                       h-3.5
                                       text-gray-400">
                            </i>


                            <input
                                id="email"
                                name="email"
                                type="email"
                                placeholder="company@email.com"
                                class="w-full
                                       h-9
                                       pl-8
                                       pr-3
                                       rounded-xl
                                       border border-gray-200
                                       bg-white
                                       shadow-sm
                                       outline-none
                                       text-xs
                                       text-gray-700
                                       placeholder:text-gray-400
                                       focus:border-[#2b0b9e]
                                       focus:ring-2
                                       focus:ring-[#2b0b9e]/10"
                            >

                        </div>

                    </div>


                    <!-- Phone -->

                    <div>

                        <label
                            class="block
                                   text-xs
                                   font-medium
                                   text-[#25253b]
                                   mb-1.5">

                            Phone number
                            <span class="text-red-500">*</span>

                        </label>


                        <div class="flex">

                            <div
                                class="h-9
                                       px-2.5
                                       flex items-center
                                       rounded-l-xl
                                       bg-gray-50
                                       border border-gray-200
                                       border-r-0
                                       text-[10px]
                                       text-gray-500">

                                +998

                            </div>


                            <input
                                id="phoneNumber"
                                name="phone_number"
                                type="text"
                                placeholder="90 123 45 67"
                                class="w-full
                                       h-9
                                       px-2.5
                                       rounded-r-xl
                                       border border-gray-200
                                       bg-white
                                       shadow-sm
                                       outline-none
                                       text-xs
                                       text-gray-700
                                       placeholder:text-gray-400
                                       focus:border-[#2b0b9e]
                                       focus:ring-2
                                       focus:ring-[#2b0b9e]/10"
                            >

                        </div>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- PASSWORD + CONFIRM -->
                <!-- ================================================= -->

                <div
                    class="grid grid-cols-2
                           gap-3
                           mb-3">


                    <!-- Password -->

                    <div>

                        <label
                            class="block
                                   text-xs
                                   font-medium
                                   text-[#25253b]
                                   mb-1.5">

                            Password
                            <span class="text-red-500">*</span>

                        </label>


                        <div class="relative">

                            <i
                                data-lucide="lock"
                                class="absolute
                                       left-3
                                       top-1/2
                                       -translate-y-1/2
                                       w-3.5
                                       h-3.5
                                       text-gray-400">
                            </i>


                            <input
                                id="password"
                                name="password"
                                type="password"
                                placeholder="••••••••"
                                class="w-full
                                       h-9
                                       pl-8
                                       pr-9
                                       rounded-xl
                                       border border-gray-200
                                       bg-white
                                       shadow-sm
                                       outline-none
                                       text-xs
                                       text-gray-700
                                       placeholder:text-gray-400
                                       focus:border-[#2b0b9e]
                                       focus:ring-2
                                       focus:ring-[#2b0b9e]/10"
                            >


                            <button
                                type="button"
                                onclick="togglePassword(
                                    'password',
                                    'passwordIcon'
                                )"
                                class="absolute
                                       right-3
                                       top-1/2
                                       -translate-y-1/2
                                       text-gray-400">

                                <i
                                    id="passwordIcon"
                                    data-lucide="eye-off"
                                    class="w-3.5 h-3.5">
                                </i>

                            </button>

                        </div>

                    </div>


                    <!-- Confirm password -->

                    <div>

                        <label
                            class="block
                                   text-xs
                                   font-medium
                                   text-[#25253b]
                                   mb-1.5">

                            Confirm password
                            <span class="text-red-500">*</span>

                        </label>


                        <div class="relative">

                            <i
                                data-lucide="lock"
                                class="absolute
                                       left-3
                                       top-1/2
                                       -translate-y-1/2
                                       w-3.5
                                       h-3.5
                                       text-gray-400">
                            </i>


                            <input
                                id="confirmPassword"
                                name="confirm_password"
                                type="password"
                                placeholder="••••••••"
                                class="w-full
                                       h-9
                                       pl-8
                                       pr-9
                                       rounded-xl
                                       border border-gray-200
                                       bg-white
                                       shadow-sm
                                       outline-none
                                       text-xs
                                       text-gray-700
                                       placeholder:text-gray-400
                                       focus:border-[#2b0b9e]
                                       focus:ring-2
                                       focus:ring-[#2b0b9e]/10"
                            >


                            <button
                                type="button"
                                onclick="togglePassword(
                                    'confirmPassword',
                                    'confirmPasswordIcon'
                                )"
                                class="absolute
                                       right-3
                                       top-1/2
                                       -translate-y-1/2
                                       text-gray-400">

                                <i
                                    id="confirmPasswordIcon"
                                    data-lucide="eye-off"
                                    class="w-3.5 h-3.5">
                                </i>

                            </button>

                        </div>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- REGION + ADDRESS -->
                <!-- ================================================= -->

                <div
                    class="grid grid-cols-2
                           gap-3
                           mb-3">


                    <!-- Region -->

                    <div>

                        <label
                            class="block
                                   text-xs
                                   font-medium
                                   text-[#25253b]
                                   mb-1.5">

                            Region
                            <span class="text-red-500">*</span>

                        </label>


                        <select
                            id="region"
                            name="region"
                            class="w-full
                                   h-9
                                   px-3
                                   rounded-xl
                                   border border-gray-200
                                   bg-white
                                   shadow-sm
                                   outline-none
                                   text-xs
                                   text-gray-600
                                   focus:border-[#2b0b9e]
                                   focus:ring-2
                                   focus:ring-[#2b0b9e]/10">

                            <option value="">
                                Select region
                            </option>

                            <option>Tashkent</option>
                            <option>Samarkand</option>
                            <option>Bukhara</option>
                            <option>Fergana</option>
                            <option>Andijan</option>

                        </select>

                    </div>


                    <!-- Address -->

                    <div>

                        <label
                            class="block
                                   text-xs
                                   font-medium
                                   text-[#25253b]
                                   mb-1.5">

                            Address

                            <span
                                class="text-[9px]
                                       text-gray-400
                                       font-normal">

                                (optional)

                            </span>

                        </label>


                        <input
                            id="address"
                            name="address"
                            type="text"
                            placeholder="Organization address"
                            class="w-full
                                   h-9
                                   px-3
                                   rounded-xl
                                   border border-gray-200
                                   bg-white
                                   shadow-sm
                                   outline-none
                                   text-xs
                                   text-gray-700
                                   placeholder:text-gray-400
                                   focus:border-[#2b0b9e]
                                   focus:ring-2
                                   focus:ring-[#2b0b9e]/10"
                        >

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- TERMS -->
                <!-- ================================================= -->

                <label
                    class="flex
                           items-center
                           gap-2
                           cursor-pointer
                           mb-3">

                    <input
                        type="checkbox"
                        class="w-3.5
                               h-3.5
                               rounded
                               border-gray-300
                               accent-[#250a91]"
                    >


                    <span class="text-[10px]
                                 text-gray-500">

                        I agree to the

                        <a
                            href="#"
                            class="text-[#2f188d]
                                   hover:underline">

                            Terms of Service

                        </a>

                        and

                        <a
                            href="#"
                            class="text-[#2f188d]
                                   hover:underline">

                            Privacy Policy

                        </a>

                    </span>

                </label>


                <!-- ================================================= -->
                <!-- SIGN UP -->
                <!-- ================================================= -->

                <button
                    id="registerButton"
                    type="submit"
                    class="w-full
                           h-10
                           rounded-xl
                           bg-[#250a91]
                           hover:bg-[#1f0878]
                           text-white
                           text-xs
                           font-semibold
                           shadow-[0_5px_12px_rgba(37,10,145,0.25)]
                           transition duration-200">

                    Sign Up

                    <i
                        data-lucide="arrow-right"
                        class="inline-block
                               w-3.5
                               h-3.5
                               ml-1
                               align-middle">
                    </i>

                </button>


                <!-- ================================================= -->
                <!-- SIGN IN -->
                <!-- ================================================= -->

                <div class="text-center mt-2">

                    <span
                        class="text-[11px]
                               text-gray-500">

                        Already have an account?

                    </span>


                    <a
                        href="{{ route('organization.login') }}"
                        class="text-[11px]
                               font-semibold
                               text-[#2f188d]
                               hover:underline
                               ml-1">

                        Sign in

                    </a>

                </div>

            </div>

        </div>


        <!-- Copyright -->

        <div class="px-20 pb-5">

            <p class="text-[10px] text-gray-400">

                © 2026 izisol. All rights reserved.

            </p>

        </div>

    </div>


    <!-- ================================================= -->
    <!-- RIGHT SIDE -->
    <!-- ================================================= -->

    <div
        class="relative
               w-[56%]
               overflow-hidden
               bg-gradient-to-br
               from-[#30148d]
               via-[#29117d]
               to-[#1d0c5e]">


        <!-- ================= DECORATIVE CIRCLES ================= -->

        <div
            class="absolute
                   -top-[230px]
                   -right-[170px]
                   w-[430px]
                   h-[430px]
                   rounded-full
                   border border-white/10">
        </div>


        <div
            class="absolute
                   -top-[145px]
                   -right-[80px]
                   w-[285px]
                   h-[285px]
                   rounded-full
                   border border-white/10">
        </div>


        <div
            class="absolute
                   -top-[85px]
                   -right-[15px]
                   w-[170px]
                   h-[170px]
                   rounded-full
                   border border-white/10">
        </div>


        <!-- Green dot -->

        <div
            class="absolute
                   top-[153px]
                   right-[91px]
                   w-6
                   h-6
                   rounded-full
                   bg-green-500/20
                   flex items-center
                   justify-center">

            <div
                class="w-2.5
                       h-2.5
                       rounded-full
                       bg-green-400">
            </div>

        </div>


        <!-- Bottom circles -->

        <div
            class="absolute
                   -bottom-[180px]
                   -left-[90px]
                   w-[330px]
                   h-[330px]
                   rounded-full
                   border border-white/10">
        </div>


        <div
            class="absolute
                   -bottom-[120px]
                   -left-[30px]
                   w-[220px]
                   h-[220px]
                   rounded-full
                   border border-white/10">
        </div>


        <!-- ================= RIGHT CONTENT ================= -->

        <div
            class="relative
                   z-10
                   h-full
                   px-[86px]
                   pt-[50px]">


            <!-- Logo -->

            <div
                class="flex
                       items-center
                       gap-2
                       mb-[67px]">

                <div
                    class="w-7
                           h-7
                           rounded-lg
                           bg-white
                           flex items-center
                           justify-center">

                    <span
                        class="text-[#2c117f]
                               text-sm
                               font-bold">

                        i

                    </span>

                </div>


                <span
                    class="text-white
                           text-lg
                           font-bold">

                    izisol

                </span>

            </div>


            <!-- Text -->

            <div class="max-w-[550px]">


                <!-- Small heading -->

                <p
                    class="text-[13px]
                           tracking-[3px]
                           font-medium
                           text-white/45
                           uppercase
                           mb-5">

                    Logistics partnership

                </p>


                <!-- Main heading -->

                <h2
                    class="text-[50px]
                           leading-[1.2]
                           font-bold
                           tracking-tight
                           text-white
                           mb-6">

                    A reliable network<br>
                    of partners for<br>
                    your cargo.

                </h2>


                <!-- Description -->

                <p
                    class="text-[15px]
                           leading-6
                           text-white/50
                           max-w-[520px]">

                    Connect with verified logistics partners
                    and manage your cargo operations
                    in one professional platform.

                </p>


                <!-- ================= FEATURES ================= -->

                <div class="mt-11 space-y-4">


                    <!-- Feature 1 -->

                    <div class="flex items-center gap-4">

                        <div
                            class="w-9
                                   h-9
                                   rounded-xl
                                   bg-white/10
                                   border border-white/5
                                   flex items-center
                                   justify-center">

                            <i
                                data-lucide="shield-check"
                                class="w-[18px]
                                       h-[18px]
                                       text-white/70">
                            </i>

                        </div>


                        <span
                            class="text-sm
                                   text-white/60">

                            Verified organizations

                        </span>

                    </div>


                    <!-- Feature 2 -->

                    <div class="flex items-center gap-4">

                        <div
                            class="w-9
                                   h-9
                                   rounded-xl
                                   bg-white/10
                                   border border-white/5
                                   flex items-center
                                   justify-center">

                            <i
                                data-lucide="globe-2"
                                class="w-[18px]
                                       h-[18px]
                                       text-white/70">
                            </i>

                        </div>


                        <span
                            class="text-sm
                                   text-white/60">

                            Logistics opportunities across Uzbekistan

                        </span>

                    </div>


                    <!-- Feature 3 -->

                    <div class="flex items-center gap-4">

                        <div
                            class="w-9
                                   h-9
                                   rounded-xl
                                   bg-white/10
                                   border border-white/5
                                   flex items-center
                                   justify-center">

                            <i
                                data-lucide="lock"
                                class="w-[18px]
                                       h-[18px]
                                       text-white/70">
                            </i>

                        </div>


                        <span
                            class="text-sm
                                   text-white/60">

                            Your data is securely protected

                        </span>

                    </div>

                </div>

            </div>


            <!-- ================= STATISTIC ================= -->

            <div
                class="absolute
                       bottom-10
                       right-10
                       z-20
                       w-[166px]
                       h-[78px]
                       rounded-2xl
                       bg-white/[0.06]
                       border border-white/10
                       backdrop-blur-sm
                       px-5
                       py-4">

                <p
                    class="text-[11px]
                           text-white/35
                           mb-1">

                    Partners on platform

                </p>


                <div
                    class="text-[22px]
                           leading-none
                           font-bold
                           text-white">

                    2,400<span class="text-green-400">+</span>

                </div>

            </div>

        </div>

    </div>

</div>


<!-- ================================================= -->
<!-- JAVASCRIPT -->
<!-- ================================================= -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

</body>
</html>
