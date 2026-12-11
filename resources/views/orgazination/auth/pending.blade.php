<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Account Under Review</title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body class="min-h-screen bg-white flex items-center justify-center px-4">

<div class="w-full max-w-[520px]">

    <!-- Card -->
    <div
        class="bg-white
               border border-gray-200
               rounded-2xl
               shadow-[0_20px_50px_rgba(0,0,0,0.06)]
               px-9 py-9
               text-center"
    >

        <!-- Clock Icon -->
        <div class="flex justify-center mb-6">

            <div
                class="w-[72px] h-[72px]
                       rounded-full
                       bg-[#fff2cc]
                       flex items-center justify-center"
            >
                <i
                    data-lucide="clock-3"
                    class="w-[38px] h-[38px]
                           text-[#e09a00]
                           stroke-[2]"
                ></i>
            </div>

        </div>


        <!-- Small Label -->
        <div
            class="text-[12px]
                   font-bold
                   tracking-[3px]
                   text-[#3c3c3c]
                   mb-3"
        >
            CARGO MARKETPLACE
        </div>


        <!-- Title -->
        <h1
            class="text-[28px]
                   leading-[1.2]
                   font-bold
                   text-[#111111]
                   mb-4"
        >
            Your account is under review
        </h1>


        <!-- Description -->
        <p
            class="max-w-[390px]
                   mx-auto
                   text-[14px]
                   leading-[1.7]
                   text-gray-500
                   mb-7"
        >
            Thank you for registering!
            Your organization details are currently being
            reviewed by our admin team. This usually takes
            1–2 business days.
        </p>


        <!-- Email Notification -->
        <div
            class="w-full
                   flex items-center
                   gap-3
                   text-left
                   bg-[#e8f6ff]
                   border border-[#b9e3ff]
                   rounded-xl
                   px-4 py-4
                   mb-7"
        >

            <i
                data-lucide="mail"
                class="w-[19px] h-[19px]
                       text-[#245a7c]
                       shrink-0"
            ></i>

            <span
                class="text-[13px]
                       font-medium
                       text-[#245a7c]"
            >
                We'll notify you by email once your account is approved
            </span>

        </div>


        <!-- Back Button -->
        <a
            href="{{ url('/') }}"
            class="w-full
                   h-10
                   flex items-center
                   justify-center
                   gap-2
                   rounded-xl
                   border border-gray-200
                   bg-white
                   text-[13px]
                   font-medium
                   text-gray-700
                   hover:bg-gray-50
                   transition"
        >

            <i
                data-lucide="arrow-left"
                class="w-[15px] h-[15px]"
            ></i>

            Back to homepage

        </a>

    </div>

</div>


<script>
    lucide.createIcons();
</script>

</body>
</html>
