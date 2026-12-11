<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HaulFlow - Create Cargo</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        purple: '#5420F5',
                        bg: '#F5F6FC',
                        border: '#D9DDEE',
                    }
                }
            }
        }
    </script>
</head>

<body class="bg-[#F5F6FC] text-[#17173A]">

<!-- ===================================================== -->
<!-- HEADER -->
<!-- ===================================================== -->

<header class="h-[64px] bg-white border-b border-[#E0E2EC] flex items-center justify-between px-8">

    <!-- Logo -->
    <div class="flex items-center gap-2">

        <div class="w-[24px] h-[24px] rounded-[7px] bg-[#5420F5] flex items-center justify-center">

            <svg
                class="w-[14px] h-[14px] text-white"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                viewBox="0 0 24 24"
            >
                <rect x="3" y="6" width="12" height="10" rx="1"/>
                <path stroke-linecap="round" d="M15 9h3l3 3v4h-6V9z"/>
                <circle cx="7" cy="18" r="2"/>
                <circle cx="18" cy="18" r="2"/>
            </svg>

        </div>

        <span class="font-bold text-[14px]">
            haul<span class="text-[#5420F5]">Flow</span>
        </span>

    </div>


    <!-- User -->
    <div class="flex items-center gap-4">

        <span class="text-[10px] text-[#6B6F8A]">
            Cargo owner
        </span>

        <div class="w-[23px] h-[23px] rounded-full bg-[#E3E9FF] flex items-center justify-center">
            <span class="text-[9px] font-semibold text-[#5420F5]">
                AC
            </span>
        </div>

        <svg
            class="w-3 h-3 text-[#777B94]"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            viewBox="0 0 24 24"
        >
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
        </svg>

    </div>

</header>


<!-- ===================================================== -->
<!-- PAGE -->
<!-- ===================================================== -->

<main class="max-w-[1180px] mx-auto px-6 pb-[100px]">

    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 pt-[20px] text-[9px]">

        <span class="text-[#8C91AA]">
            My cargos
        </span>

        <svg
            class="w-3 h-3 text-[#9EA2B7]"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            viewBox="0 0 24 24"
        >
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/>
        </svg>

        <span class="font-semibold text-[#20203F]">
            Create cargo
        </span>

    </div>


    <!-- ================================================= -->
    <!-- TITLE -->
    <!-- ================================================= -->

    <div class="mt-[18px]">

        <div class="text-[8px] tracking-[1.4px] font-bold text-[#5420F5] uppercase">
            New shipment
        </div>

        <div class="flex items-end justify-between">

            <div>

                <h1 class="mt-[6px] text-[28px] leading-[34px] font-semibold text-[#15152E]">
                    Create cargo
                </h1>

                <p class="mt-[5px] text-[10px] text-[#8589A3]">
                    Add the details of your shipment to find the right carrier.
                </p>

            </div>


            <!-- Secure posting -->
            <div class="flex items-center gap-1 text-[8px] font-semibold text-[#00A875] mb-[3px]">

                <svg
                    class="w-[11px] h-[11px]"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    viewBox="0 0 24 24"
                >
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7l8-4z"/>
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M9 12l2 2 4-4"/>
                </svg>

                Secure posting

            </div>

        </div>

    </div>


    <!-- ================================================= -->
    <!-- CONTENT GRID -->
    <!-- ================================================= -->

    <div class="grid grid-cols-[1fr_320px] gap-5 mt-[22px]">


        <!-- ================================================= -->
        <!-- LEFT: CARGO DETAILS -->
        <!-- ================================================= -->

        <section class="bg-white border border-[#DDE0EC] rounded-[9px] overflow-hidden shadow-[0_1px_2px_rgba(20,20,50,0.03)]">

            <!-- Card header -->
            <div class="h-[61px] px-5 border-b border-[#E2E4ED] flex items-center gap-3">

                <div class="w-[24px] h-[24px] rounded-[7px] bg-[#EFEDFF] flex items-center justify-center">

                    <svg
                        class="w-[13px] h-[13px] text-[#5420F5]"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        viewBox="0 0 24 24"
                    >
                        <path stroke-linejoin="round"
                              d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/>
                        <path stroke-linejoin="round"
                              d="M4 7.5l8 4.5 8-4.5"/>
                        <path d="M12 12v9"/>
                    </svg>

                </div>

                <div>

                    <div class="text-[10px] font-semibold text-[#272743]">
                        Cargo details
                    </div>

                    <div class="text-[8px] text-[#969AB0] mt-[2px]">
                        Tell carriers everything they need to know.
                    </div>

                </div>

            </div>


            <div class="p-6">

                <!-- Cargo name -->
                <div>

                    <label class="label">
                        Cargo name <span>*</span>
                    </label>

                    <input
                        type="text"
                        placeholder="e.g. Electronics shipment"
                        class="input"
                    >

                </div>


                <!-- ================================================= -->
                <!-- ROUTE -->
                <!-- ================================================= -->

                <div class="route-box mt-[14px]">

                    <div class="flex items-center gap-2 mb-[13px]">

                        <svg
                            class="w-[12px] h-[12px] text-[#5420F5]"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            viewBox="0 0 24 24"
                        >
                            <circle cx="6" cy="6" r="2"/>
                            <circle cx="18" cy="18" r="2"/>
                            <path stroke-linecap="round" d="M8 7l8 8"/>
                        </svg>

                        <span class="text-[11px] font-semibold text-[#353554]">
                            Route
                        </span>

                    </div>


                    <div class="grid grid-cols-[1fr_1fr_32px_1fr_1fr] items-end gap-2">

                        <!-- From country -->
                        <div>

                            <label class="label">
                                From country <span>*</span>
                            </label>

                            <div class="select">
                                Germany

                                <svg class="select-arrow" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                                </svg>

                            </div>

                        </div>


                        <!-- From city -->
                        <div>

                            <label class="label">
                                From city <span>*</span>
                            </label>

                            <div class="select">
                                Berlin

                                <svg class="select-arrow" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                                </svg>

                            </div>

                        </div>


                        <!-- Arrow -->
                        <div class="flex justify-center pb-[8px]">

                            <svg
                                class="w-[17px] h-[17px] text-[#AAB0C2]"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.6"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" d="M5 12h13"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 7l5 5-5 5"/>
                            </svg>

                        </div>


                        <!-- To country -->
                        <div>

                            <label class="label">
                                To country <span>*</span>
                            </label>

                            <div class="select">
                                France

                                <svg class="select-arrow" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                                </svg>

                            </div>

                        </div>


                        <!-- To city -->
                        <div>

                            <label class="label">
                                To city <span>*</span>
                            </label>

                            <div class="select">
                                Paris

                                <svg class="select-arrow" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                                </svg>

                            </div>

                        </div>

                    </div>


                    <!-- Route summary -->
                    <div class="mt-[14px] pt-[11px] border-t border-[#E4E6EF] flex items-center justify-between">

                        <div class="flex items-center gap-2 text-[8px] text-[#5D617B]">

                            <svg
                                class="w-[11px] h-[11px] text-[#7C5CFF]"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                viewBox="0 0 24 24"
                            >
                                <circle cx="12" cy="12" r="8"/>
                                <circle cx="12" cy="12" r="2"/>
                            </svg>

                            Berlin

                            <span class="text-[#A3A7BA]">→</span>

                            <svg
                                class="w-[11px] h-[11px] text-[#7C5CFF]"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                viewBox="0 0 24 24"
                            >
                                <circle cx="12" cy="12" r="8"/>
                                <circle cx="12" cy="12" r="2"/>
                            </svg>

                            Paris

                        </div>

                        <span class="text-[8px] text-[#999DB2]">
                            1,050 km
                        </span>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- WEIGHT / VOLUME / QUANTITY -->
                <!-- ================================================= -->

                <div class="grid grid-cols-3 gap-3 mt-[14px]">

                    <div>

                        <label class="label">
                            Weight <span>*</span>
                        </label>

                        <div class="relative">

                            <input
                                type="number"
                                placeholder="0"
                                class="input pr-10"
                            >

                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[8px] text-[#9297AA]">
                                kg
                            </span>

                        </div>

                    </div>


                    <div>

                        <label class="label">
                            Volume <span>*</span>
                        </label>

                        <div class="relative">

                            <input
                                type="number"
                                placeholder="0"
                                class="input pr-10"
                            >

                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[8px] text-[#9297AA]">
                                m³
                            </span>

                        </div>

                    </div>


                    <div>

                        <label class="label">
                            Quantity <span>*</span>
                        </label>

                        <input
                            type="number"
                            placeholder="0"
                            class="input"
                        >

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- DATES -->
                <!-- ================================================= -->

                <div class="grid grid-cols-2 gap-3 mt-[14px]">

                    <div>

                        <label class="label">
                            Loading date <span>*</span>
                        </label>

                        <div class="relative">

                            <input
                                type="text"
                                placeholder="mm/dd/yyyy"
                                class="input pr-9"
                            >

                            <svg
                                class="absolute right-3 top-1/2 -translate-y-1/2 w-[12px] h-[12px] text-[#6F738A]"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                viewBox="0 0 24 24"
                            >
                                <rect x="3" y="4" width="18" height="17" rx="2"/>
                                <path d="M16 2v4M8 2v4M3 9h18"/>
                            </svg>

                        </div>

                    </div>


                    <div>

                        <label class="label">
                            Unloading date <span>*</span>
                        </label>

                        <div class="relative">

                            <input
                                type="text"
                                placeholder="mm/dd/yyyy"
                                class="input pr-9"
                            >

                            <svg
                                class="absolute right-3 top-1/2 -translate-y-1/2 w-[12px] h-[12px] text-[#6F738A]"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                viewBox="0 0 24 24"
                            >
                                <rect x="3" y="4" width="18" height="17" rx="2"/>
                                <path d="M16 2v4M8 2v4M3 9h18"/>
                            </svg>

                        </div>

                    </div>

                </div>


                <!-- Transport type -->
                <div class="mt-[14px]">

                    <label class="label">
                        Transport type <span>*</span>
                    </label>

                    <div class="select">
                        Full truckload

                        <svg class="select-arrow" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                        </svg>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- PRICE -->
                <!-- ================================================= -->

                <div class="grid grid-cols-[180px_145px_1fr] gap-3 mt-[14px]">

                    <!-- Price -->
                    <div>

                        <label class="label">
                            Price <span>*</span>
                        </label>

                        <div class="flex">

                            <input
                                type="text"
                                placeholder="0.00"
                                class="h-[40px] w-full border border-[#D8DCEA] rounded-l-[5px] px-2 text-[9px] outline-none focus:border-[#5420F5]"
                            >

                            <button
                                class="w-[48px] h-[40px] border border-l-0 border-[#D8DCEA] rounded-r-[5px] text-[8px] text-[#535772] flex items-center justify-center gap-1"
                            >
                                EUR

                                <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                                </svg>

                            </button>

                        </div>

                    </div>


                    <!-- Advance -->
                    <div>

                        <label class="label">
                            Advance amount
                        </label>

                        <div class="relative">

                            <input
                                type="text"
                                placeholder="Optional"
                                class="input pr-8"
                            >

                            <span class="absolute right-2 top-1/2 -translate-y-1/2 text-[7px] text-[#A0A4B6]">
                                EUR
                            </span>

                        </div>

                    </div>


                    <!-- Payment -->
                    <div>

                        <label class="label">
                            Payment type <span>*</span>
                        </label>

                        <div class="flex items-center gap-3 h-[30px]">

                            <label class="radio-label">
                                <input type="radio" name="payment">
                                <span>Cash</span>
                            </label>

                            <label class="radio-label">
                                <input type="radio" name="payment">
                                <span>Card</span>
                            </label>

                            <label class="radio-label">
                                <input type="radio" name="payment" checked>
                                <span>Transfer</span>
                            </label>

                        </div>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- CARGO CLASS -->
                <!-- ================================================= -->

                <div class="mt-[14px]">

                    <label class="label">
                        Cargo class <span>*</span>
                    </label>


                    <div class="grid grid-cols-2 gap-2">

                        <!-- Standard -->
                        <label class="class-card">

                            <input
                                type="radio"
                                name="cargo_class"
                                class="hidden"
                            >

                            <div class="radio-circle"></div>

                            <div>

                                <div class="text-[9px] font-semibold text-[#30304C]">
                                    Standard
                                </div>

                                <div class="text-[7px] text-[#9498AE] mt-[2px]">
                                    Regular shipment
                                </div>

                            </div>

                        </label>


                        <!-- Premium -->
                        <label class="class-card selected">

                            <input
                                type="radio"
                                name="cargo_class"
                                class="hidden"
                                checked
                            >

                            <div class="radio-circle checked"></div>

                            <div>

                                <div class="flex items-center gap-1">

                                    <span class="text-[9px] font-semibold text-[#30304C]">
                                        Premium
                                    </span>

                                </div>

                                <div class="text-[7px] text-[#9498AE] mt-[2px]">
                                    Priority carrier matching
                                </div>

                            </div>


                            <svg
                                class="ml-auto w-[13px] h-[13px] text-[#F5A500]"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linejoin="round"
                                      d="M12 3l2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3z"/>
                            </svg>

                        </label>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- ADDITIONAL INFO -->
                <!-- ================================================= -->

                <div class="mt-[14px]">

                    <label class="label">
                        Additional info
                    </label>

                    <textarea
                        rows="3"
                        placeholder="Add any special handling instructions or notes for carriers..."
                        class="w-full border border-[#D8DCEA] rounded-[5px] px-2.5 py-2 text-[9px] outline-none resize-none placeholder:text-[#B0B4C4] focus:border-[#5420F5]"
                    ></textarea>

                </div>

            </div>

        </section>


        <!-- ================================================= -->
        <!-- RIGHT -->
        <!-- ================================================= -->

        <div class="space-y-3">

            <!-- Required documents -->
            <section class="bg-white border border-[#DDE0EC] rounded-[9px] p-4">

                <div class="flex items-center gap-2">

                    <div class="w-[24px] h-[24px] rounded-[7px] bg-[#E7FBF4] flex items-center justify-center">

                        <svg
                            class="w-[13px] h-[13px] text-[#00A875]"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linejoin="round" d="M6 3h9l4 4v14H6V3z"/>
                            <path stroke-linejoin="round" d="M14 3v5h5"/>
                            <path stroke-linecap="round" d="M9 13h6M9 17h6"/>
                        </svg>

                    </div>

                    <div>

                        <div class="text-[10px] font-semibold">
                            Required documents
                        </div>

                        <div class="text-[8px] text-[#969AB0] mt-[2px]">
                            Choose what the driver must provide.
                        </div>

                    </div>

                </div>


                <div class="border-t border-[#E7E8F0] mt-3 pt-3 space-y-2">

                    <label class="checkbox-row">
                        <input type="checkbox" checked>
                        <span>CMR</span>
                    </label>

                    <label class="checkbox-row">
                        <input type="checkbox" checked>
                        <span>Invoice</span>
                    </label>

                    <label class="checkbox-row">
                        <input type="checkbox">
                        <span>Customs declaration</span>
                    </label>

                    <label class="checkbox-row">
                        <input type="checkbox">
                        <span>Certificate</span>
                    </label>

                    <label class="checkbox-row">
                        <input type="checkbox">
                        <span>Other</span>
                    </label>

                </div>


                <div class="border-t border-[#E7E8F0] mt-3 pt-3">

                    <p class="text-[7px] leading-[11px] text-[#A0A4B5]">
                        These documents will be required from the driver once cargo is picked up.
                    </p>


                    <div class="text-[8px] font-semibold text-[#666A83] mt-3 mb-2">
                        Selected documents
                    </div>


                    <div class="flex gap-1.5">

                        <span class="document-tag">
                            CMR
                            <span>×</span>
                        </span>

                        <span class="document-tag">
                            Invoice
                            <span>×</span>
                        </span>

                    </div>

                </div>

            </section>


            <!-- Pro tip -->
            <div class="border border-[#B9D3FF] bg-[#EEF5FF] rounded-[9px] p-3 flex gap-2">

                <div class="w-[17px] h-[17px] rounded-[5px] bg-[#D9E7FF] flex items-center justify-center flex-shrink-0">

                    <span class="text-[#5420F5] text-[11px]">
                        +
                    </span>

                </div>

                <div>

                    <div class="text-[8px] font-semibold text-[#3D55A8]">
                        Pro tip
                    </div>

                    <p class="text-[7px] text-[#7181B4] mt-1 leading-[10px]">
                        Clear cargo details attract more qualified carrier applications.
                    </p>

                </div>

            </div>

        </div>

    </div>

</main>


<!-- ===================================================== -->
<!-- BOTTOM BAR -->
<!-- ===================================================== -->

<footer class="fixed bottom-0 left-0 right-0 h-[42px] bg-white border-t border-[#DDE0EA] flex items-center justify-end px-[calc((100%-870px)/2)] gap-2">

    <button onclick="window.history.back()"
        class="h-[28px] px-4 rounded-[5px] border border-[#D5D8E3] bg-white text-[9px] text-[#555A73] hover:bg-[#F8F8FA]"
    >
        Cancel
    </button>


    <button
        class="h-[28px] px-4 rounded-[5px] bg-[#5420F5] hover:bg-[#4214D4] text-white text-[9px] font-semibold flex items-center gap-1.5 shadow-sm"
    >

        <svg
            class="w-[11px] h-[11px]"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            viewBox="0 0 24 24"
        >
            <path stroke-linejoin="round"
                  d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/>
            <path stroke-linejoin="round"
                  d="M4 7.5l8 4.5 8-4.5"/>
            <path d="M12 12v9"/>
        </svg>

        Publish cargo

    </button>

</footer>


<!-- ===================================================== -->
<!-- STYLES -->
<!-- ===================================================== -->

<style>

    .label {
        display: block;
        font-size: 11px;
        font-weight: 600;
        color: #4A4D68;
        margin-bottom: 5px;
    }

    .label span {
        color: #F04438;
    }


    .input {
        width: 100%;
        height: 40px;

        border: 1px solid #D8DCEA;
        border-radius: 5px;

        background: white;

        padding: 0 9px;

        font-size: 12px;

        color: #333650;

        outline: none;
    }

    .input::placeholder {
        color: #B1B5C5;
    }

    .input:focus {
        border-color: #8D72FF;
        box-shadow: 0 0 0 2px rgba(84, 32, 245, 0.06);
    }


    .select {
        position: relative;

        width: 100%;
        height: 40px;

        display: flex;
        align-items: center;

        border: 1px solid #D8DCEA;
        border-radius: 5px;

        padding: 0 25px 0 9px;

        font-size: 12px;
        color: #4D516D;

        background: white;
    }

    .select-arrow {
        position: absolute;

        width: 10px;
        height: 10px;

        right: 8px;

        color: #8F94A9;
    }


    .route-box {
        border: 1px solid #D8DCEA;
        border-radius: 8px;

        padding: 16px 12px 10px;

        background: white;
    }


    .radio-label {
        display: flex;
        align-items: center;
        gap: 4px;

        font-size: 12px;
        color: #666A83;
    }

    .radio-label input {
        width: 10px;
        height: 10px;

        accent-color: #5420F5;
    }


    .class-card {
        min-height: 45px;

        border: 1px solid #D8DCEA;
        border-radius: 6px;

        padding: 8px 10px;

        display: flex;
        align-items: center;
        gap: 8px;

        cursor: pointer;

        background: white;
    }

    .class-card:hover {
        border-color: #B4A4FF;
    }

    .class-card.selected {
        border: 2px solid #F2A900;
        background: #FFFBEF;
        padding: 7px 9px;
    }


    .radio-circle {
        width: 11px;
        height: 11px;

        border: 1px solid #C5C9D7;
        border-radius: 50%;

        flex-shrink: 0;
    }

    .radio-circle.checked {
        border: 3px solid #5420F5;
        background: white;
    }


    .checkbox-row {
        display: flex;
        align-items: center;
        gap: 7px;

        font-size: 8px;
        color: #62667F;

        cursor: pointer;
    }

    .checkbox-row input {
        width: 12px;
        height: 12px;

        accent-color: #5420F5;
    }


    .document-tag {
        display: inline-flex;
        align-items: center;
        gap: 5px;

        background: #EEF1FF;

        color: #5360B0;

        padding: 5px 7px;

        border-radius: 3px;

        font-size: 7px;
    }

    .document-tag span {
        color: #7880A5;
        font-size: 9px;
    }


    @media (max-width: 950px) {

        main {
            max-width: 100%;
        }

        .grid {
            grid-template-columns: 1fr !important;
        }

        footer {
            padding-left: 20px !important;
            padding-right: 20px !important;
        }

    }


    @media (max-width: 650px) {

        main {
            padding-left: 10px;
            padding-right: 10px;
        }

        .grid-cols-3 {
            grid-template-columns: 1fr !important;
        }

        .grid-cols-2 {
            grid-template-columns: 1fr !important;
        }

        .grid-cols-\[180px_145px_1fr\] {
            grid-template-columns: 1fr !important;
        }

    }

    .label {
        font-size: 11px;
        margin-bottom: 7px;
    }

    .input {
        height: 40px;
        font-size: 12px;
        padding-left: 12px;
        padding-right: 12px;
    }

    .select {
        height: 40px;
        font-size: 12px;
        padding-left: 12px;
    }

    .route-box {
        padding: 15px;
    }

    .checkbox-row {
        font-size: 11px;
    }

    .class-card {
        min-height: 58px;
        padding: 11px 13px;
    }

    .document-tag {
        font-size: 10px;
        padding: 6px 9px;
    }
</style>

</body>
</html>
