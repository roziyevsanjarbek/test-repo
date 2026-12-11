<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Cargo - CG-7842</title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])
</head>

<body class="bg-[#F8FAFC] text-[#101828] antialiased">

<div class="min-h-screen">

    {{-- =========================================================
        TOP NAVBAR
    ========================================================== --}}

    <header class="h-[62px] bg-white border-b border-[#E4E7EC]">

        <div class="h-full px-[89px] flex items-center justify-between">

            {{-- Breadcrumb --}}

            <div class="flex items-center gap-4">

                <a
                    href="{{ url()->previous() }}"
                    class="text-[#667085] hover:text-[#101828]"
                >
                    <svg
                        class="w-[17px] h-[17px]"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M19 12H5"
                        />

                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M12 19l-7-7 7-7"
                        />
                    </svg>
                </a>


                <a
                    href="{{ url('/cargo') }}"
                    class="text-[13px] text-[#667085] hover:text-[#155EEF]"
                >
                    Cargo
                </a>


                <svg
                    class="w-[13px] h-[13px] text-[#98A2B3]"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M9 18l6-6-6-6"
                    />
                </svg>


                <span class="text-[13px] text-[#344054] font-medium">
                    CG-7842
                </span>

            </div>


            {{-- Right --}}

            <div class="flex items-center gap-4">

                <div class="relative w-[230px]">

                    <svg
                        class="absolute left-3 top-1/2 -translate-y-1/2 w-[15px] h-[15px] text-[#98A2B3]"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        viewBox="0 0 24 24"
                    >
                        <circle
                            cx="11"
                            cy="11"
                            r="7"
                        />

                        <path
                            stroke-linecap="round"
                            d="M20 20l-4-4"
                        />
                    </svg>


                    <input
                        type="text"
                        placeholder="Search cargo, drivers..."
                        class="w-full h-[34px] rounded-[9px] border border-[#DDE3EC] bg-white pl-[35px] pr-3 text-[11px] outline-none placeholder:text-[#98A2B3] focus:border-[#98B7F5]"
                    >

                </div>



            </div>

        </div>

    </header>


    {{-- =========================================================
        PAGE
    ========================================================== --}}

    <main class="px-[89px] py-[27px]">

        {{-- =====================================================
            CARGO HEADER
        ====================================================== --}}

        <div class="flex items-start justify-between">

            <div>

                {{-- Status --}}

                <div
                    class="flex items-center gap-2 text-[10px] uppercase tracking-[1px] text-[#98A2B3]"
                >

                    <span>
                        OPEN CARGO
                    </span>

                    <span>/</span>

                    <span>
                        CREATED OCT 20, 2024
                    </span>

                </div>


                {{-- Title --}}

                <div class="flex items-center gap-3 mt-[8px]">

                    <h1
                        class="text-[21px] leading-7 font-semibold text-[#101828]"
                    >
                        Machinery parts · Warsaw to Berlin
                    </h1>


                    {{-- Open --}}

                    <span
                        class="px-[9px] h-[22px] rounded-full bg-[#F0F7FF] border border-[#B7D5FF] text-[#155EEF] text-[10px] font-semibold flex items-center"
                    >
                        Open
                    </span>

                </div>


                {{-- Meta --}}

                <div
                    class="flex items-center gap-2 mt-[6px] text-[11px] text-[#667085]"
                >

                    <span>#</span>

                    <span>
                        CG-7842
                    </span>

                    <span>·</span>

                    <span>
                        12 pallets
                    </span>

                    <span>·</span>

                    <span>
                        Full truckload
                    </span>

                </div>

            </div>


            {{-- Actions --}}

            <div class="flex items-center gap-2">

                <a
                    href="{{ route('cargo.index') }}"
                    class="h-[36px] px-[13px] rounded-[9px] border border-[#DDE3EC] bg-white flex items-center gap-2 text-[11px] font-semibold text-[#344054] hover:bg-[#F9FAFB]"
                >

                    <svg
                        class="w-[14px] h-[14px]"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M15 19l-7-7 7-7"
                        />
                    </svg>

                    Back

                </a>

                <a
                    href="{{ route('cargo.edit') }}"
                    class="h-[36px] px-[13px] rounded-[9px] border border-[#DDE3EC] bg-white flex items-center gap-2 text-[11px] font-semibold text-[#344054] hover:bg-[#F9FAFB]"
                >

                    <svg
                        class="w-[14px] h-[14px]"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M12 20h9"
                        />

                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M16.5 3.5a2.1 2.1 0 013 3L8 18l-4 1 1-4L16.5 3.5z"
                        />
                    </svg>

                    Edit

                </a>


                <button
                    type="button"
                    class="h-[36px] px-[13px] rounded-[9px] border border-[#FDA4AF] bg-white flex items-center gap-2 text-[11px] font-semibold text-[#F04438] hover:bg-[#FFF1F2]"
                >

                    <svg
                        class="w-[14px] h-[14px]"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M4 7h16"
                        />

                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M10 11v6"
                        />

                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M14 11v6"
                        />

                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M6 7l1 14h10l1-14"
                        />

                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M9 7V4h6v3"
                        />
                    </svg>

                    Delete

                </button>

            </div>

        </div>


        {{-- =====================================================
            TABS
        ====================================================== --}}

        <div
            class="mt-[25px] border-b border-[#DDE3EC]"
        >

            <div class="flex items-center gap-[26px]">

                {{-- Overview --}}

                <a
                    href="?tab=overview"
                    class="cargo-tab {{ request('tab', 'overview') === 'overview' ? 'active' : '' }}"
                >
                    Overview
                </a>


                {{-- Applications --}}

                <a
                    href="?tab=applications"
                    class="cargo-tab {{ request('tab') === 'applications' ? 'active' : '' }}"
                >

                    Applications

                    <span class="tab-count">
                        4
                    </span>

                </a>


                {{-- Tracking --}}

                <a
                    href="?tab=tracking"
                    class="cargo-tab {{ request('tab') === 'tracking' ? 'active' : '' }}"
                >
                    Tracking
                </a>


                {{-- Documents --}}

                <a
                    href="?tab=documents"
                    class="cargo-tab {{ request('tab') === 'documents' ? 'active' : '' }}"

                >

                    Documents

                    <span class="tab-count">
                        4
                    </span>

                </a>

            </div>

        </div>


        {{-- =====================================================
            TAB CONTENT
        ====================================================== --}}

        <div class="pt-[21px]">


            {{-- =================================================
                OVERVIEW
            ================================================== --}}

            @if(request('tab', 'overview') === 'overview')

                <div class="grid grid-cols-3 gap-[17px]">

                    {{-- ROUTE --}}

                    <div class="detail-card">

                        <div class="detail-card-header">

                            <div class="detail-icon">

                                <svg
                                    class="w-[15px] h-[15px]"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        d="M5 6h5l3 6h6"
                                    />

                                    <circle
                                        cx="5"
                                        cy="6"
                                        r="2"
                                    />

                                    <circle
                                        cx="19"
                                        cy="12"
                                        r="2"
                                    />

                                </svg>

                            </div>

                            <span>
                                Route
                            </span>

                        </div>


                        <div class="p-[18px]">

                            <div class="grid grid-cols-[1fr_150px_1fr] items-end gap-3">

                                {{-- Pickup --}}
                                <div>

                                    <div class="text-[9px] text-[#8A9AB3]">
                                        Pickup
                                    </div>

                                    <div class="mt-[5px] text-[12px] font-semibold text-[#101828]">
                                        Warsaw, Poland
                                    </div>

                                    <div class="mt-[5px] text-[9px] text-[#667085]">
                                        Oct 25 · 08:00-12:00
                                    </div>

                                </div>


                                {{-- Route --}}
                                <div class="relative h-[35px] flex items-center justify-center">

                                    {{-- Left line --}}
                                    <div
                                        class="absolute left-0 right-[55%] top-1/2 border-t border-dashed border-[#B98CFF]"
                                    ></div>


                                    {{-- Right line --}}
                                    <div
                                        class="absolute left-[45%] right-0 top-1/2 border-t border-dashed border-[#B98CFF]"
                                    ></div>


                                    {{-- Left point --}}
                                    <span
                                        class="absolute left-0 top-1/2 -translate-y-1/2 w-[8px] h-[8px] rounded-full bg-[#7E22CE]"
                                    ></span>


                                    {{-- Truck --}}
                                    <span
                                        class="relative z-10 w-[28px] h-[28px] bg-white flex items-center justify-center"
                                    >

                <svg
                    class="w-[19px] h-[19px] text-[#7E22CE]"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.7"
                    viewBox="0 0 24 24"
                >

                    {{-- Truck body --}}
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M3 6.5h11v10H3v-10z"
                    />

                    {{-- Cabin --}}
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M14 10h3.5l3.5 3.5v3H14V10z"
                    />

                    {{-- Wheels --}}
                    <circle
                        cx="7"
                        cy="18"
                        r="2"
                    />

                    <circle
                        cx="18"
                        cy="18"
                        r="2"
                    />

                </svg>

            </span>


                                    {{-- Delivery point --}}
                                    <span
                                        class="absolute right-0 top-1/2 -translate-y-1/2"
                                    >

                <svg
                    class="w-[18px] h-[18px] text-[#7E22CE]"
                    fill="white"
                    stroke="currentColor"
                    stroke-width="1.8"
                    viewBox="0 0 24 24"
                >

                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0z"
                    />

                    <circle
                        cx="12"
                        cy="10"
                        r="2.5"
                    />

                </svg>

            </span>

                                </div>


                                {{-- Delivery --}}
                                <div class="text-right">

                                    <div class="text-[9px] text-[#8A9AB3]">
                                        Delivery
                                    </div>

                                    <div class="mt-[5px] text-[12px] font-semibold text-[#101828]">
                                        Berlin, Germany
                                    </div>

                                    <div class="mt-[5px] text-[9px] text-[#667085]">
                                        Oct 27 · 09:00-14:00
                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>


                    {{-- DATES --}}

                    <div class="detail-card">

                        <div class="detail-card-header">

                            <div class="detail-icon">

                                <svg
                                    class="w-[15px] h-[15px]"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    viewBox="0 0 24 24"
                                >
                                    <rect
                                        x="3"
                                        y="4"
                                        width="18"
                                        height="17"
                                        rx="2"
                                    />

                                    <path
                                        stroke-linecap="round"
                                        d="M16 2v4M8 2v4M3 10h18"
                                    />

                                </svg>

                            </div>

                            <span>
                                Dates
                            </span>

                        </div>


                        <div class="p-[18px] grid grid-cols-2 gap-4">

                            <div>

                                <div class="field-label">
                                    Loading date
                                </div>

                                <div class="field-value">
                                    Oct 25, 2024
                                </div>

                                <div class="field-small">
                                    Friday
                                </div>

                            </div>


                            <div>

                                <div class="field-label">
                                    Unloading date
                                </div>

                                <div class="field-value">
                                    Oct 27, 2024
                                </div>

                                <div class="field-small">
                                    Sunday
                                </div>

                            </div>

                        </div>

                    </div>


                    {{-- CARGO SPECIFICATIONS --}}

                    <div class="detail-card">

                        <div class="detail-card-header">

                            <div class="detail-icon">

                                <svg
                                    class="w-[15px] h-[15px]"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linejoin="round"
                                        d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"
                                    />

                                    <path
                                        stroke-linejoin="round"
                                        d="M4 7.5l8 4.5 8-4.5"
                                    />

                                    <path
                                        stroke-linecap="round"
                                        d="M12 12v9"
                                    />

                                </svg>

                            </div>

                            <span>
                                Cargo specifications
                            </span>

                        </div>


                        <div class="p-[18px] grid grid-cols-2 gap-y-[18px]">

                            <div>

                                <div class="field-label">
                                    Total weight
                                </div>

                                <div class="field-value">
                                    8,400 kg
                                </div>

                            </div>


                            <div>

                                <div class="field-label">
                                    Volume
                                </div>

                                <div class="field-value">
                                    42.5 m³
                                </div>

                            </div>


                            <div>

                                <div class="field-label">
                                    Quantity
                                </div>

                                <div class="field-value">
                                    12 pallets
                                </div>

                            </div>


                            <div>

                                <div class="field-label">
                                    Transport type
                                </div>

                                <div class="field-value">
                                    Full truckload
                                </div>

                            </div>

                        </div>

                    </div>


                    {{-- PRICE --}}

                    <div class="detail-card">

                        <div class="detail-card-header">

                            <div class="detail-icon">

                                <svg
                                    class="w-[15px] h-[15px]"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        d="M12 3v18"
                                    />

                                    <path
                                        stroke-linecap="round"
                                        d="M17 7H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H7"
                                    />

                                </svg>

                            </div>

                            <span>
                                Price & payment
                            </span>

                        </div>


                        <div class="p-[18px]">

                            <div class="flex items-end justify-between">

                                <div>

                                    <div class="field-label">
                                        Original price
                                    </div>

                                    <div
                                        class="text-[25px] leading-7 font-semibold text-[#101828] mt-1"
                                    >
                                        $2,600

                                        <span
                                            class="text-[12px] font-normal text-[#667085]"
                                        >
                                            USD
                                        </span>

                                    </div>

                                </div>


                                <span
                                    class="px-[9px] py-[4px] rounded-full bg-[#ECFDF3] border border-[#6CE9A6] text-[#039855] text-[9px] font-semibold"
                                >
                                    Payment secured
                                </span>

                            </div>


                            <div
                                class="border-t border-[#E4E7EC] mt-[16px] pt-[14px] grid grid-cols-2"
                            >

                                <div>

                                    <div class="field-label">
                                        Advance amount
                                    </div>

                                    <div class="field-value">
                                        $1,040 (40%)
                                    </div>

                                </div>


                                <div>

                                    <div class="field-label">
                                        Payment type
                                    </div>

                                    <div class="field-value">
                                        Bank transfer
                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>


                    {{-- ASSIGNED DRIVER --}}

                    <div class="detail-card">

                        <div class="detail-card-header">

                            <div class="detail-icon">

                                <svg
                                    class="w-[15px] h-[15px]"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    viewBox="0 0 24 24"
                                >
                                    <circle
                                        cx="12"
                                        cy="8"
                                        r="4"
                                    />

                                    <path
                                        stroke-linecap="round"
                                        d="M4 21a8 8 0 0116 0"
                                    />

                                </svg>

                            </div>

                            <span>
                                Assigned driver
                            </span>

                        </div>


                        <div class="p-[18px]">

                            <div class="flex items-center gap-3">

                                <div
                                    class="w-[40px] h-[40px] rounded-full bg-[#E0EDFF] flex items-center justify-center"
                                >
                                    <span
                                        class="text-[11px] font-semibold text-[#155EEF]"
                                    >
                                        MP
                                    </span>
                                </div>


                                <div>

                                    <div class="text-[14px] font-semibold">
                                        Mikhail Petrov
                                    </div>

                                    <div
                                        class="mt-1 text-[10px] text-[#667085]"
                                    >
                                        ☎ +48 512 884 219
                                    </div>

                                </div>

                            </div>


                            <a
                                href="#"
                                class="inline-block mt-[18px] text-[11px] text-[#155EEF] font-semibold"
                            >
                                View driver profile ↗
                            </a>

                        </div>

                    </div>


                    {{-- POSTED BY --}}

                    <div class="detail-card">

                        <div class="detail-card-header">

                            <div class="detail-icon">

                                <svg
                                    class="w-[15px] h-[15px]"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        d="M4 5h16v14H4z"
                                    />

                                    <path
                                        stroke-linecap="round"
                                        d="M8 9h8M8 13h5"
                                    />

                                </svg>

                            </div>

                            <span>
                                Posted by
                            </span>

                        </div>


                        <div class="p-[18px]">

                            <div class="flex items-center gap-3">

                                <div
                                    class="w-[40px] h-[40px] rounded-[10px] bg-[#101828] flex items-center justify-center"
                                >
                                    <span
                                        class="text-[11px] font-semibold text-white"
                                    >
                                        NM
                                    </span>
                                </div>


                                <div>

                                    <div class="text-[14px] font-semibold">
                                        Nordline Manufacturing
                                    </div>

                                    <span
                                        class="inline-flex mt-[4px] px-[8px] py-[3px] rounded-full bg-[#F2F4F7] text-[#667085] text-[9px] font-semibold"
                                    >
                                        Organization
                                    </span>

                                </div>

                            </div>


                            <div
                                class="mt-[16px] text-[10px] text-[#667085]"
                            >
                                Warsaw, Poland
                                <span class="mx-2">·</span>
                                24 active cargo
                            </div>

                        </div>

                    </div>


                    {{-- DOCUMENTS --}}

                    <div
                        class="detail-card col-span-3"
                    >

                        <div class="detail-card-header">

                            <div class="detail-icon">

                                <svg
                                    class="w-[15px] h-[15px]"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        d="M6 3h8l4 4v14H6z"
                                    />

                                    <path
                                        stroke-linecap="round"
                                        d="M14 3v5h5"
                                    />

                                </svg>

                            </div>

                            <span>
                                Required documents
                            </span>

                        </div>


                        <div class="p-[17px] grid grid-cols-4 gap-3">

                            @foreach([
                                'CMR waybill',
                                'Commercial invoice',
                                'Cargo insurance',
                                'Packing list'
                            ] as $document)

                                <div
                                    class="h-[48px] bg-[#F8FAFC] border border-[#EDF0F5] rounded-[9px] flex items-center gap-3 px-3"
                                >

                                    <span
                                        class="w-[25px] h-[25px] rounded-full bg-[#D1FADF] text-[#039855] flex items-center justify-center text-[13px]"
                                    >
                                        ✓
                                    </span>

                                    <span class="text-[11px] font-medium">
                                        {{ $document }}
                                    </span>

                                </div>

                            @endforeach

                        </div>

                    </div>

                </div>


                {{-- =================================================
                    APPLICATIONS
                ================================================== --}}

            @elseif(request('tab') === 'applications')

                <div>

                    <div class="flex items-start justify-between">

                        <div>

                            <h2 class="text-[17px] font-semibold">
                                Driver applications
                            </h2>

                            <p class="mt-1 text-[11px] text-[#667085]">
                                Review offers from verified carriers for this cargo.
                            </p>

                        </div>


                        <button
                            class="h-[33px] px-[13px] rounded-[8px] bg-[#4F00E8] text-white text-[10px] font-semibold"
                        >
                            ↑ &nbsp; Invite driver
                        </button>

                    </div>


                    <div class="detail-card mt-[19px] overflow-hidden">

                        <div
                            class="h-[63px] px-[18px] flex items-center justify-between border-b border-[#E4E7EC]"
                        >

                            <div class="text-[12px] font-semibold">
                                4 applications received
                            </div>


                            <button
                                class="h-[34px] px-[12px] rounded-[8px] border border-[#DDE3EC] bg-white text-[10px] text-[#344054]"
                            >
                                All statuses
                                <span class="ml-2">⌄</span>
                            </button>

                        </div>


                        <div
                            class="h-[38px] bg-[#F9FAFB] grid grid-cols-[1.3fr_1fr_.8fr_1.5fr_.8fr_.8fr] items-center px-[18px]"
                        >

                            <div class="table-heading">
                                DRIVER
                            </div>

                            <div class="table-heading">
                                OFFERED PRICE
                            </div>

                            <div class="table-heading">
                                OFFERED DATE
                            </div>

                            <div class="table-heading">
                                COMMENT
                            </div>

                            <div class="table-heading">
                                STATUS
                            </div>

                            <div class="table-heading text-right">
                                ACTIONS
                            </div>

                        </div>


                        @foreach([
                            [
                                'initials' => 'MP',
                                'name' => 'Mikhail Petrov',
                                'phone' => '+48 512 884 219',
                                'price' => '$2,480',
                                'diff' => '-$120',
                                'date' => 'Oct 24, 2024',
                                'comment' => 'I can pick up on the requested date. My truck is ready...',
                                'status' => 'Pending'
                            ],
                            [
                                'initials' => 'SA',
                                'name' => 'Sofia Andersson',
                                'phone' => '+46 70 481 22 91',
                                'price' => '$2,650',
                                'diff' => '+$50',
                                'date' => 'Oct 23, 2024',
                                'comment' => 'Available for this route and can provide live tracking...',
                                'status' => 'Pending'
                            ],
                            [
                                'initials' => 'LW',
                                'name' => 'Lukas Weber',
                                'phone' => '+49 151 204 881',
                                'price' => '$2,540',
                                'diff' => '-$60',
                                'date' => 'Oct 22, 2024',
                                'comment' => 'I regularly run this corridor and know the customs...',
                                'status' => 'Rejected'
                            ],
                            [
                                'initials' => 'AP',
                                'name' => 'Andrei Popescu',
                                'phone' => '+40 721 883 410',
                                'price' => '$2,700',
                                'diff' => '+$100',
                                'date' => 'Oct 21, 2024',
                                'comment' => 'Can offer a dedicated vehicle with two drivers...',
                                'status' => 'Pending'
                            ]
                        ] as $application)

                            <div
                                class="min-h-[69px] grid grid-cols-[1.3fr_1fr_.8fr_1.5fr_.8fr_.8fr] items-center px-[18px] border-b border-[#E4E7EC]"
                            >

                                <div class="flex items-center gap-3">

                                    <div
                                        class="w-[29px] h-[29px] rounded-full bg-[#E0EDFF] flex items-center justify-center"
                                    >
                                        <span class="text-[9px] font-semibold text-[#155EEF]">
                                            {{ $application['initials'] }}
                                        </span>
                                    </div>


                                    <div>

                                        <div class="text-[11px] font-semibold">
                                            {{ $application['name'] }}
                                        </div>

                                        <div class="text-[9px] text-[#667085]">
                                            {{ $application['phone'] }}
                                        </div>

                                    </div>

                                </div>


                                <div>

                                    <div class="text-[12px] font-bold">
                                        {{ $application['price'] }}
                                    </div>

                                    <span
                                        class="text-[9px] font-semibold {{ str_starts_with($application['diff'], '-') ? 'text-[#039855] bg-[#ECFDF3]' : 'text-[#B54708] bg-[#FFFAEB]' }} px-[5px] py-[2px] rounded"
                                    >
                                        {{ $application['diff'] }}
                                    </span>

                                </div>


                                <div class="text-[10px] text-[#667085]">
                                    {{ $application['date'] }}
                                </div>


                                <div>

                                    <div
                                        class="text-[10px] text-[#667085] truncate max-w-[210px]"
                                    >
                                        {{ $application['comment'] }}
                                    </div>

                                    <a
                                        href="#"
                                        class="text-[9px] text-[#4F00E8] font-semibold"
                                    >
                                        Read more
                                    </a>

                                </div>


                                <div>

                                    <span
                                        class="status-pill {{ $application['status'] === 'Pending' ? 'status-pending' : 'status-rejected' }}"
                                    >
                                        {{ $application['status'] }}
                                    </span>

                                </div>


                                <div class="flex justify-end gap-2">

                                    @if($application['status'] === 'Pending')

                                        <button
                                            class="h-[29px] px-[11px] rounded-[8px] bg-[#039855] text-white text-[9px] font-semibold"
                                        >
                                            Accept
                                        </button>

                                        <button
                                            class="h-[29px] px-[11px] rounded-[8px] border border-[#FDA4AF] text-[#F04438] text-[9px] font-semibold"
                                        >
                                            Reject
                                        </button>

                                    @else

                                        <span class="text-[#98A2B3]">
                                            ...
                                        </span>

                                    @endif

                                </div>

                            </div>

                        @endforeach

                    </div>

                </div>


                {{-- =================================================
                    TRACKING
                ================================================== --}}

            @elseif(request('tab') === 'tracking')

                <div class="grid grid-cols-[1.2fr_.9fr] gap-[18px]">

                    {{-- Status history --}}

                    <div class="detail-card">

                        <div class="detail-card-header">

                            <div class="detail-icon">
                                ◷
                            </div>

                            <span>
                                Shipment status history
                            </span>

                        </div>


                        <div class="p-[20px]">

                            @foreach([
                                ['title' => 'Cargo listing created', 'date' => 'Oct 20, 2024 · 09:42', 'desc' => 'Posted by Nordline Manufacturing', 'done' => true],
                                ['title' => 'Driver assigned', 'date' => 'Oct 24, 2024 · 14:18', 'desc' => 'Mikhail Petrov accepted the shipment', 'done' => true],
                                ['title' => 'Arrived at pickup', 'date' => 'Oct 25, 2024 · 08:26', 'desc' => 'GPS 52.2297, 21.0122', 'done' => true],
                                ['title' => 'Cargo loaded', 'date' => 'Oct 25, 2024 · 10:04', 'desc' => 'All 12 pallets secured and documented', 'done' => true],
                                ['title' => 'In transit to destination', 'date' => 'Oct 25, 2024 · 11:36', 'desc' => 'GPS 52.5401, 19.7062', 'done' => true],
                                ['title' => 'Arrived at delivery', 'date' => 'Expected Oct 27, 2024', 'desc' => 'Waiting for driver update', 'done' => false],
                            ] as $index => $event)

                                <div class="relative flex gap-3 pb-[21px]">

                                    {{-- line --}}

                                    @if($index < 5)
                                        <div
                                            class="absolute left-[8px] top-[18px] bottom-0 w-px bg-[#DDE3EC]"
                                        ></div>
                                    @endif


                                    <div
                                        class="relative z-10 w-[17px] h-[17px] rounded-full border flex items-center justify-center {{ $event['done'] ? 'border-[#12B76A] text-[#12B76A] bg-white' : 'border-[#CBD5E1] text-[#CBD5E1] bg-white' }}"
                                    >
                                        @if($event['done'])
                                            <span class="text-[9px]">
                                                ✓
                                            </span>
                                        @endif
                                    </div>


                                    <div>

                                        <div class="flex items-center gap-2">

                                            <span class="text-[12px] font-semibold">
                                                {{ $event['title'] }}
                                            </span>

                                            @if($event['title'] === 'In transit to destination')

                                                <span
                                                    class="px-[7px] py-[3px] rounded-full bg-[#FFFAEB] border border-[#FEDF89] text-[#B54708] text-[8px] font-semibold"
                                                >
                                                    Current
                                                </span>

                                            @endif

                                        </div>


                                        <div class="text-[9px] text-[#667085] mt-1">
                                            {{ $event['date'] }}
                                        </div>

                                        <div class="text-[9px] text-[#98A2B3] mt-1">
                                            {{ $event['desc'] }}
                                        </div>

                                    </div>

                                </div>

                            @endforeach

                        </div>

                    </div>


                    {{-- Live location --}}

                    <div class="detail-card">

                        <div class="detail-card-header">

                            <div class="detail-icon">

                                <svg
                                    class="w-[15px] h-[15px]"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M12 21s7-5.3 7-11a7 7 0 10-14 0c0 5.7 7 11 7 11z"
                                    />

                                    <circle
                                        cx="12"
                                        cy="10"
                                        r="2"
                                    />

                                </svg>

                            </div>

                            <span>
                                Live location
                            </span>

                        </div>


                        <div class="p-[18px]">

                            <div
                                class="h-[230px] rounded-[10px] bg-[#F1F5FB] relative flex items-center justify-center overflow-hidden"
                            >

                                {{-- circles --}}

                                <div
                                    class="absolute w-[220px] h-[160px] rounded-full border border-[#A9C9FF]"
                                ></div>

                                <div
                                    class="absolute w-[160px] h-[125px] rounded-full border border-[#7FAEFF]"
                                ></div>


                                {{-- truck --}}

                                <div class="relative z-10">

                                    <div
                                        class="w-[42px] h-[42px] rounded-full bg-[#4F00E8] flex items-center justify-center shadow-lg"
                                    >

                                        <svg
                                            class="w-[20px] h-[20px] text-white"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M3 7h11v10H3V7z"
                                            />

                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M14 10h4l3 3v4h-7v-7z"
                                            />

                                            <circle
                                                cx="7"
                                                cy="18"
                                                r="2"
                                            />

                                            <circle
                                                cx="18"
                                                cy="18"
                                                r="2"
                                            />

                                        </svg>

                                    </div>


                                    <div
                                        class="mt-[14px] px-[11px] py-[7px] rounded-[8px] bg-white shadow text-[9px] font-semibold"
                                    >
                                        Near Poznań, Poland
                                    </div>

                                </div>

                            </div>


                            <div
                                class="mt-[15px] flex items-center justify-between text-[10px]"
                            >

                                <span class="text-[#667085]">
                                    Last updated 8 min ago
                                </span>

                                <span class="font-medium">
                                    52.5401, 19.7062
                                </span>

                            </div>

                        </div>

                    </div>

                </div>


                {{-- =================================================
                    DOCUMENTS
                ================================================== --}}

            @elseif(request('tab') === 'documents')

                <div>

                    <div class="flex items-start justify-between">

                        <div>

                            <h2 class="text-[17px] font-semibold">
                                Cargo documents
                            </h2>

                            <p class="mt-1 text-[11px] text-[#667085]">
                                All files attached to this cargo listing.
                            </p>

                        </div>


                        <button
                            class="h-[33px] px-[13px] rounded-[8px] bg-[#4F00E8] text-white text-[10px] font-semibold"
                        >
                            ↑ &nbsp; Upload document
                        </button>

                    </div>


                    <div class="grid grid-cols-4 gap-[17px] mt-[19px]">

                        @foreach([
                            [
                                'type' => 'PDF',
                                'name' => 'CMR waybill',
                                'file' => 'cmr_waybill_7842.pdf',
                                'date' => 'Oct 25, 2024',
                                'by' => 'Mikhail Petrov',
                                'red' => true
                            ],
                            [
                                'type' => 'PDF',
                                'name' => 'Commercial invoice',
                                'file' => 'invoice_7842.pdf',
                                'date' => 'Oct 24, 2024',
                                'by' => 'Nordline Manufacturing',
                                'red' => true
                            ],
                            [
                                'type' => 'IMAGE',
                                'name' => 'Loading photos',
                                'file' => 'loading_photos.zip',
                                'date' => 'Oct 25, 2024',
                                'by' => 'Mikhail Petrov',
                                'red' => false
                            ],
                            [
                                'type' => 'PDF',
                                'name' => 'Cargo insurance',
                                'file' => 'insurance_policy.pdf',
                                'date' => 'Oct 20, 2024',
                                'by' => 'Nordline Manufacturing',
                                'red' => true
                            ]
                        ] as $document)

                            <div class="detail-card p-[15px]">

                                {{-- Preview --}}

                                <div
                                    class="h-[128px] rounded-[9px] bg-[#F8FAFC] flex items-center justify-center"
                                >

                                    @if($document['red'])

                                        <svg
                                            class="w-[42px] h-[42px] text-[#FF4757]"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.7"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M6 3h8l4 4v14H6V3z"
                                            />

                                            <path
                                                stroke-linecap="round"
                                                d="M14 3v5h5"
                                            />

                                            <path
                                                stroke-linecap="round"
                                                d="M9 13h6M9 16h6"
                                            />

                                        </svg>

                                    @else

                                        <svg
                                            class="w-[45px] h-[45px] text-[#5B8DEF]"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.7"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linejoin="round"
                                                d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"
                                            />

                                            <path
                                                stroke-linejoin="round"
                                                d="M4 7.5l8 4.5 8-4.5"
                                            />

                                            <path
                                                stroke-linecap="round"
                                                d="M12 12v9"
                                            />

                                        </svg>

                                    @endif

                                </div>


                                <div class="flex items-center justify-between mt-[12px]">

                                    <span
                                        class="px-[7px] py-[3px] rounded-full {{ $document['red'] ? 'bg-[#FFF1F2] text-[#F04438] border border-[#FDA4AF]' : 'bg-[#EEF4FF] text-[#4F00E8] border border-[#B7D5FF]' }} text-[8px] font-semibold"
                                    >
                                        {{ $document['type'] }}
                                    </span>


                                    <button
                                        class="text-[#98A2B3] text-[15px]"
                                    >
                                        ···
                                    </button>

                                </div>


                                <div
                                    class="mt-[8px] text-[12px] font-semibold"
                                >
                                    {{ $document['name'] }}
                                </div>


                                <div
                                    class="mt-[5px] text-[9px] text-[#667085]"
                                >
                                    {{ $document['file'] }}
                                </div>


                                <div
                                    class="border-t border-[#E4E7EC] mt-[12px] pt-[10px]"
                                >

                                    <div class="text-[9px] text-[#667085]">
                                        Uploaded {{ $document['date'] }}
                                    </div>

                                    <div
                                        class="text-[9px] text-[#344054] mt-[3px]"
                                    >
                                        by {{ $document['by'] }}
                                    </div>

                                </div>


                                <div class="flex gap-2 mt-[12px]">

                                    <button
                                        class="flex-1 h-[30px] rounded-[7px] border border-[#DDE3EC] bg-white text-[9px] font-semibold hover:bg-[#F9FAFB]"
                                    >
                                        View
                                    </button>


                                    <button
                                        class="w-[36px] h-[30px] rounded-[7px] border border-[#DDE3EC] flex items-center justify-center"
                                    >

                                        <svg
                                            class="w-[13px] h-[13px] text-[#667085]"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M12 3v12"
                                            />

                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M7 10l5 5 5-5"
                                            />

                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M5 21h14"
                                            />

                                        </svg>

                                    </button>

                                </div>

                            </div>

                        @endforeach

                    </div>

                </div>

            @endif

        </div>

    </main>

</div>

</body>
</html>
