<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>FreightFlow - Applications</title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#155EEF',
                        border: '#E4E7EC',
                        text: '#101828',
                        muted: '#667085',
                        bg: '#F8FAFC'
                    }
                }
            }
        }
    </script>

    <style>

        /* ============================================================= */
        /* APPLICATIONS — scoped refresh (does not affect other pages)    */
        /* ============================================================= */

        .ap-page .filter-button {
            font-size: 13px;
            transition: border-color .18s ease, background-color .18s ease, box-shadow .18s ease;
        }

        .ap-page .filter-button:hover {
            border-color: #CBD5E1;
        }

        /* ---------- Stat cards ---------- */

        .ap-page .stat-card {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease;
        }

        .ap-page .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 3px;
            opacity: 0;
            transition: opacity .22s ease;
        }

        .ap-page .stat-card:hover {
            transform: translateY(-3px);
            border-color: #D7E4FF;
            box-shadow: 0 14px 28px -12px rgba(16, 24, 40, .18);
        }

        .ap-page .stat-card:hover::before {
            opacity: 1;
        }

        .ap-page .stat-card:nth-of-type(1)::before { background: #155EEF; }
        .ap-page .stat-card:nth-of-type(2)::before { background: #12B76A; }
        .ap-page .stat-card:nth-of-type(3)::before { background: #F04438; }

        .ap-page .stat-title {
            font-size: 13px;
        }

        .ap-page .stat-number {
            font-size: 30px;
            line-height: 34px;
            font-variant-numeric: tabular-nums;
        }

        .ap-page .stat-description {
            font-size: 11px;
        }

        /* ---------- Table ---------- */

        .ap-page .table-heading {
            font-size: 11px;
        }

        .ap-page .application-row {
            transition: background-color .18s ease, box-shadow .18s ease;
            animation: apFadeIn .3s ease both;
        }

        .ap-page .application-row:hover {
            background: #F8FBFF;
            box-shadow: inset 3px 0 0 #155EEF;
            position: relative;
            z-index: 1;
        }

        @keyframes apFadeIn {
            from { opacity: 0; transform: translateY(4px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .ap-page .cargo-name {
            font-size: 14px;
            transition: color .18s ease;
        }

        .ap-page .application-row:hover .cargo-name {
            color: #155EEF;
        }

        .ap-page .cargo-route {
            font-size: 12px;
        }

        .ap-page .driver-name {
            font-size: 12px;
        }

        .ap-page .phone {
            font-size: 11px;
        }

        .ap-page .price {
            font-size: 14px;
            transition: color .18s ease;
        }

        .ap-page .application-row:hover .price {
            color: #155EEF;
        }

        .ap-page .original {
            font-size: 10px;
        }

        .ap-page .date {
            font-size: 12px;
        }

        .ap-page .pickup {
            font-size: 10px;
        }

        .ap-page .comment {
            font-size: 11px;
            line-height: 16px;
        }

        .ap-page .comment button {
            transition: color .15s ease;
        }

        .ap-page .comment button:hover {
            color: #0B44C7;
        }

        .ap-page .status {
            gap: 6px;
            font-size: 11px;
            transition: transform .18s ease;
        }

        .ap-page .status::before {
            content: '';
            width: 6px;
            height: 6px;
            flex-shrink: 0;
            border-radius: 999px;
            background: currentColor;
        }

        .ap-page .application-row:hover .status {
            transform: translateY(-1px);
        }

        .ap-page .status-pending { border: 1px solid #FEDF89; }
        .ap-page .status-accepted { border: 1px solid #ABEFC6; }
        .ap-page .status-rejected { border: 1px solid #FDA4AF; }

        .ap-page .accept-button,
        .ap-page .reject-button {
            transition: transform .16s ease, box-shadow .18s ease, background-color .18s ease;
        }

        .ap-page .accept-button:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 16px -6px rgba(3, 152, 85, .5);
        }

        .ap-page .reject-button:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 16px -6px rgba(225, 29, 72, .22);
        }

        /* ---------- Pagination ---------- */

        .ap-page .page-button {
            transition: background-color .18s ease, border-color .18s ease, transform .18s ease;
        }

        .ap-page .page-button:hover:not(.disabled) {
            background: #F9FAFB;
            border-color: #CBD5E1;
        }

        .ap-page .page-button.active {
            background: linear-gradient(135deg, #2A6BFF, #0B44C7);
            color: #FFFFFF;
            border-color: transparent;
            box-shadow: 0 4px 10px -3px rgba(21, 94, 239, .5);
        }

    </style>
</head>

<body class="bg-[#F8FAFC] text-[#101828] antialiased">

<div class="min-h-screen ap-page">

    <!-- ========================================================= -->
    <!-- HEADER -->
    <!-- ========================================================= -->

    <x-cargo.navbar></x-cargo.navbar>

    <!-- ========================================================= -->
    <!-- SIDEBAR -->
    <!-- ========================================================= -->

    <x-cargo.sidebar></x-cargo.sidebar>

    <!-- ========================================================= -->
    <!-- MAIN -->
    <!-- ========================================================= -->

    <main class="ml-[218px] pt-[69px] min-h-screen">

        <div class="px-[42px] py-[31px]">


            <!-- ================================================= -->
            <!-- PAGE HEADER -->
            <!-- ================================================= -->

            <div class="flex items-start justify-between">

                <div>

                    <div class="text-[12px] text-[#98A2B3]">
                        Workspace
                        <span class="mx-1">/</span>
                        Applications
                    </div>

                    <h1
                        class="mt-[3px] text-[22px] leading-7 font-semibold text-[#101828]"
                    >
                        Cargo applications
                    </h1>

                </div>


                <div
                    class="text-[11px] uppercase tracking-[.3px] text-[#98A2B3] mt-[28px]"
                >
                    Updated just now
                </div>

            </div>



            <!-- ================================================= -->
            <!-- STAT CARDS -->
            <!-- ================================================= -->

            <div class="grid grid-cols-3 gap-[14px] mt-[26px]">


                <!-- Pending -->

                <div class="stat-card">

                    <div class="flex items-center justify-between">

                        <span class="stat-title">
                            Total pending
                        </span>

                        <span class="today today-blue">
                            Today
                        </span>

                    </div>

                    <div class="stat-number">
                        4
                    </div>

                    <div class="stat-description">
                        Needs your review
                    </div>

                </div>


                <!-- Accepted -->

                <div class="stat-card">

                    <div class="flex items-center justify-between">

                        <span class="stat-title">
                            Accepted today
                        </span>

                        <span class="today today-green">
                            Today
                        </span>

                    </div>

                    <div class="stat-number">
                        12
                    </div>

                    <div class="stat-description">
                        Across all listings
                    </div>

                </div>


                <!-- Rejected -->

                <div class="stat-card">

                    <div class="flex items-center justify-between">

                        <span class="stat-title">
                            Rejected today
                        </span>

                        <span class="today today-red">
                            Today
                        </span>

                    </div>

                    <div class="stat-number">
                        4
                    </div>

                    <div class="stat-description">
                        Across all listings
                    </div>

                </div>

            </div>

            <!-- ========================================= -->
            <!-- SEARCH + FILTERS -->
            <!-- ========================================= -->

            <div
                class="mt-[28px] h-[60px] bg-white border border-[#DDE3EC] rounded-[14px] shadow-[0_1px_3px_rgba(16,24,40,0.08)] p-[10px] flex items-center gap-[9px]"
            >

                <!-- Search -->
                <div class="relative flex-1">

                    <svg
                        class="absolute left-3 top-1/2 -translate-y-1/2 w-[16px] h-[16px] text-[#98A2B3]"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        viewBox="0 0 24 24"
                    >
                        <circle cx="11" cy="11" r="7"/>
                        <path stroke-linecap="round" d="M20 20l-4-4"/>
                    </svg>

                    <input
                        type="text"
                        placeholder="Search by cargo name, route or ID..."
                        class="w-full h-[38px] rounded-[9px] border border-[#DDE3EC] bg-white pl-[38px] pr-3 text-[12px] text-[#101828] outline-none focus:border-[#98B7F5] focus:ring-2 focus:ring-[#155EEF]/10 placeholder:text-[#98A2B3]"
                    >

                </div>


                <!-- Filter -->
                <button class="filter-button">
                    Status
                    <svg class="filter-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                    </svg>
                </button>


                <button class="filter-button w-[127px]">
                    Cargo Class
                    <svg class="filter-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                    </svg>
                </button>


                <button class="filter-button w-[136px]">
                    Transport Type
                    <svg class="filter-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                    </svg>
                </button>


                <button class="filter-button w-[128px]">
                    Date range
                    <svg class="filter-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                    </svg>
                </button>

            </div>



            <!-- ================================================= -->
            <!-- APPLICATIONS CARD -->
            <!-- ================================================= -->

            <div
                class="mt-[25px] bg-white border border-[#DDE3EC] rounded-[14px] overflow-hidden shadow-[0_1px_3px_rgba(16,24,40,0.08)]"
            >
                <!-- ================================================= -->
                <!-- TABLE HEADER -->
                <!-- ================================================= -->

                <div
                    class="h-[40px] bg-[#F9FAFB] border-b border-[#E4E7EC] grid grid-cols-[1.55fr_1.2fr_1fr_1fr_1.5fr_.8fr_1fr] items-center px-[18px]"
                >

                    <div class="table-heading">
                        CARGO & ROUTE
                    </div>

                    <div class="table-heading">
                        DRIVER
                    </div>

                    <div class="table-heading">
                        OFFERED PRICE
                    </div>

                    <div class="table-heading">
                        PICKUP DATE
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


                <!-- ================================================= -->
                <!-- ROW 1 -->
                <!-- ================================================= -->

                <div class="application-row">

                    <div>

                        <div class="cargo-name">
                            Industrial Equipment
                        </div>

                        <div class="cargo-route">
                            <svg
                                class="w-[11px] h-[11px]"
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
                                <circle cx="12" cy="10" r="2"/>
                            </svg>

                            Warsaw

                            <span>→</span>

                            Berlin
                        </div>

                    </div>


                    <div>

                        <div class="driver-name">
                            Marek Kowalski
                        </div>

                        <div class="phone">
                            +48 502 184 992
                        </div>

                    </div>


                    <div>

                        <div class="price">
                            €720
                        </div>

                        <div class="original">
                            Original €850
                            <span class="discount">
                                (-€130)
                            </span>
                        </div>

                    </div>


                    <div>

                        <div class="date">
                            18 Jun 2024
                        </div>

                        <div class="pickup">
                            Pickup date
                        </div>

                    </div>


                    <div class="comment">

                        I have a flatbed trailer ready and can collect the equipment first...

                        <button>
                            Read more⌄
                        </button>

                    </div>


                    <div>

                        <span class="status status-pending">
                            Pending
                        </span>

                    </div>


                    <div class="actions">

                        <button class="accept-button">
                            Accept
                        </button>

                        <button class="reject-button">
                            Reject
                        </button>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- ROW 2 -->
                <!-- ================================================= -->

                <div class="application-row">

                    <div>

                        <div class="cargo-name">
                            Fresh Produce
                        </div>

                        <div class="cargo-route">

                            <svg
                                class="w-[11px] h-[11px]"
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

                                <circle cx="12" cy="10" r="2"/>

                            </svg>

                            Kraków

                            <span>→</span>

                            Prague

                        </div>

                    </div>


                    <div>

                        <div class="driver-name">
                            Tomasz Nowak
                        </div>

                        <div class="phone">
                            +48 691 445 201
                        </div>

                    </div>


                    <div>

                        <div class="price">
                            €480
                        </div>

                        <div class="original">
                            Original €450
                            <span class="increase">
                                (+€30)
                            </span>
                        </div>

                    </div>


                    <div>

                        <div class="date">
                            19 Jun 2024
                        </div>

                        <div class="pickup">
                            Pickup date
                        </div>

                    </div>


                    <div class="comment">

                        Refrigerated transport with live temperature tracking included...

                        <button>
                            Read more⌄
                        </button>

                    </div>


                    <div>

                        <span class="status status-pending">
                            Pending
                        </span>

                    </div>


                    <div class="actions">

                        <button class="accept-button">
                            Accept
                        </button>

                        <button class="reject-button">
                            Reject
                        </button>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- ROW 3 -->
                <!-- ================================================= -->

                <div class="application-row">

                    <div>

                        <div class="cargo-name">
                            Office Furniture
                        </div>

                        <div class="cargo-route">

                            <svg
                                class="w-[11px] h-[11px]"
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

                                <circle cx="12" cy="10" r="2"/>

                            </svg>

                            Gdańsk

                            <span>→</span>

                            Poznań

                        </div>

                    </div>


                    <div>

                        <div class="driver-name">
                            Piotr Wiśniewski
                        </div>

                        <div class="phone">
                            +48 604 882 177
                        </div>

                    </div>


                    <div>

                        <div class="price">
                            €320
                        </div>

                        <div class="original">
                            Original €380
                            <span class="discount">
                                (-€60)
                            </span>
                        </div>

                    </div>


                    <div>

                        <div class="date">
                            20 Jun 2024
                        </div>

                        <div class="pickup">
                            Pickup date
                        </div>

                    </div>


                    <div class="comment">

                        Small team available to help load and unload. No additional...

                        <button>
                            Read more⌄
                        </button>

                    </div>


                    <div>

                        <span class="status status-accepted">
                            Accepted
                        </span>

                    </div>


                    <div class="no-actions">
                        No actions
                    </div>

                </div>


                <!-- ================================================= -->
                <!-- ROW 4 -->
                <!-- ================================================= -->

                <div class="application-row">

                    <div>

                        <div class="cargo-name">
                            Automotive Parts
                        </div>

                        <div class="cargo-route">

                            <svg
                                class="w-[11px] h-[11px]"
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

                                <circle cx="12" cy="10" r="2"/>

                            </svg>

                            Łódź

                            <span>→</span>

                            Vienna

                        </div>

                    </div>


                    <div>

                        <div class="driver-name">
                            Adam Zieliński
                        </div>

                        <div class="phone">
                            +48 733 091 845
                        </div>

                    </div>


                    <div>

                        <div class="price">
                            €990
                        </div>

                        <div class="original">
                            Original €900
                            <span class="increase">
                                (+€90)
                            </span>
                        </div>

                    </div>


                    <div>

                        <div class="date">
                            21 Jun 2024
                        </div>

                        <div class="pickup">
                            Pickup date
                        </div>

                    </div>


                    <div class="comment">

                        My van has extra security locks and the cargo will be covered...

                        <button>
                            Read more⌄
                        </button>

                    </div>


                    <div>

                        <span class="status status-pending">
                            Pending
                        </span>

                    </div>


                    <div class="actions">

                        <button class="accept-button">
                            Accept
                        </button>

                        <button class="reject-button">
                            Reject
                        </button>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- ROW 5 -->
                <!-- ================================================= -->

                <div class="application-row">

                    <div>

                        <div class="cargo-name">
                            Construction Materials
                        </div>

                        <div class="cargo-route">

                            <svg
                                class="w-[11px] h-[11px]"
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

                                <circle cx="12" cy="10" r="2"/>

                            </svg>

                            Wrocław

                            <span>→</span>

                            Bratislava

                        </div>

                    </div>


                    <div>

                        <div class="driver-name">
                            Krzysztof Wójcik
                        </div>

                        <div class="phone">
                            +48 511 227 630
                        </div>

                    </div>


                    <div>

                        <div class="price">
                            €640
                        </div>

                        <div class="original">
                            Original €700
                            <span class="discount">
                                (-€60)
                            </span>
                        </div>

                    </div>


                    <div>

                        <div class="date">
                            22 Jun 2024
                        </div>

                        <div class="pickup">
                            Pickup date
                        </div>

                    </div>


                    <div class="comment">

                        I can offer a direct delivery with no transshipment and flexible...

                        <button>
                            Read more⌄
                        </button>

                    </div>


                    <div>

                        <span class="status status-rejected">
                            Rejected
                        </span>

                    </div>


                    <div class="no-actions">
                        No actions
                    </div>

                </div>


                <!-- ================================================= -->
                <!-- ROW 6 -->
                <!-- ================================================= -->

                <div class="application-row">

                    <div>

                        <div class="cargo-name">
                            Medical Supplies
                        </div>

                        <div class="cargo-route">

                            <svg
                                class="w-[11px] h-[11px]"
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

                                <circle cx="12" cy="10" r="2"/>

                            </svg>

                            Berlin

                            <span>→</span>

                            Prague

                        </div>

                    </div>


                    <div>

                        <div class="driver-name">
                            Robert Kamiński
                        </div>

                        <div class="phone">
                            +48 601 552 332
                        </div>

                    </div>


                    <div>

                        <div class="price">
                            €860
                        </div>

                        <div class="original">
                            Original €800
                            <span class="increase">
                                (+€60)
                            </span>
                        </div>

                    </div>


                    <div>

                        <div class="date">
                            23 Jun 2024
                        </div>

                        <div class="pickup">
                            Pickup date
                        </div>

                    </div>


                    <div class="comment">

                        Licensed carrier with experience transporting medical goods...

                        <button>
                            Read more⌄
                        </button>

                    </div>


                    <div>

                        <span class="status status-pending">
                            Pending
                        </span>

                    </div>


                    <div class="actions">

                        <button class="accept-button">
                            Accept
                        </button>

                        <button class="reject-button">
                            Reject
                        </button>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- PAGINATION -->
                <!-- Cargo sahifasidagi bilan bir xil -->
                <!-- ================================================= -->

                <div
                    class="h-[55px] border-t border-[#E4E7EC] flex items-center justify-between px-[19px]"
                >

                    <!-- Left -->

                    <div class="text-[12px] text-[#667085]">

                        Showing

                        <span class="font-medium text-[#344054]">
                            1–6
                        </span>

                        of

                        <span class="font-medium text-[#344054]">
                            24
                        </span>

                        applications

                    </div>


                    <!-- Right -->

                    <div class="flex items-center gap-2">

                        <span
                            class="text-[12px] text-[#667085] mr-1"
                        >
                            Rows per page
                        </span>


                        <!-- Rows -->

                        <button
                            class="h-[30px] min-w-[44px] px-2 rounded-[8px] border border-[#DDE3EC] bg-white text-[12px] flex items-center justify-center gap-2"
                        >

                            6

                            <svg
                                class="w-3 h-3 text-[#667085]"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M6 9l6 6 6-6"
                                />
                            </svg>

                        </button>


                        <!-- Previous -->

                        <button
                            class="page-button disabled"
                        >

                            <svg
                                class="w-3.5 h-3.5"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M15 18l-6-6 6-6"
                                />
                            </svg>

                        </button>


                        <!-- 1 -->

                        <button class="page-button active">
                            1
                        </button>


                        <!-- 2 -->

                        <button class="page-button">
                            2
                        </button>


                        <!-- 3 -->

                        <button class="page-button">
                            3
                        </button>


                        <!-- 4 -->

                        <button class="page-button">
                            4
                        </button>


                        <!-- Next -->

                        <button class="page-button">

                            <svg
                                class="w-3.5 h-3.5"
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

                        </button>

                    </div>

                </div>

            </div>

        </div>

    </main>

</div>

</body>
</html>
