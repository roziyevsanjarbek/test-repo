<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>FreightFlow - Live Tracking</title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#155EEF'
                    }
                }
            }
        }
    </script>

    <style>

        /* ============================================================= */
        /* LIVE TRACKING — scoped refresh (does not affect other pages)   */
        /* ============================================================= */

        .tr-page .search-input,
        .tr-page .filter-button {
            font-size: 13px;
            transition: border-color .18s ease, background-color .18s ease, box-shadow .18s ease;
        }

        .tr-page .filter-button:hover {
            border-color: #CBD5E1;
        }

        /* ---------- Stat cards ---------- */

        .tr-page .tracking-stat-card {
            position: relative;
            overflow: hidden;
            transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease;
        }

        .tr-page .tracking-stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 3px;
            opacity: 0;
            transition: opacity .22s ease;
        }

        .tr-page .tracking-stat-card:hover {
            transform: translateY(-3px);
            border-color: #D7E4FF;
            box-shadow: 0 14px 28px -12px rgba(16, 24, 40, .18);
        }

        .tr-page .tracking-stat-card:hover::before {
            opacity: 1;
        }

        .tr-page .tracking-stat-card:nth-of-type(1)::before { background: #155EEF; }
        .tr-page .tracking-stat-card:nth-of-type(2)::before { background: #F04438; }
        .tr-page .tracking-stat-card:nth-of-type(3)::before { background: #F79009; }
        .tr-page .tracking-stat-card:nth-of-type(4)::before { background: #667085; }

        .tr-page .stat-icon {
            transition: transform .25s ease, background-color .25s ease;
        }

        .tr-page .tracking-stat-card:hover .stat-icon {
            transform: scale(1.08) rotate(-4deg);
        }

        .tr-page .stat-value {
            font-size: 28px;
            line-height: 32px;
            font-variant-numeric: tabular-nums;
        }

        .tr-page .stat-label {
            font-size: 13px;
        }

        /* ---------- Live feed dot ---------- */

        .tr-live-dot {
            position: relative;
        }

        .tr-live-dot::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 999px;
            background: #12B76A;
            animation: trPulse 1.6s ease-out infinite;
        }

        @keyframes trPulse {
            from { opacity: .6; transform: scale(1); }
            to { opacity: 0; transform: scale(2.6); }
        }

        /* ---------- Table ---------- */

        .tr-page .table-heading {
            font-size: 11px;
        }

        .tr-page .tracking-row {
            transition: background-color .18s ease, box-shadow .18s ease;
            animation: trFadeIn .3s ease both;
        }

        .tr-page .tracking-row:hover {
            background: #F8FBFF;
            box-shadow: inset 3px 0 0 #155EEF;
            position: relative;
            z-index: 1;
        }

        @keyframes trFadeIn {
            from { opacity: 0; transform: translateY(4px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .tr-page .route-title {
            font-size: 13px;
            transition: color .18s ease;
        }

        .tr-page .tracking-row:hover .route-title {
            color: #155EEF;
        }

        .tr-page .cargo-code {
            font-size: 11px;
        }

        .tr-page .online-dot {
            position: relative;
        }

        .tr-page .online-dot::after {
            content: '';
            position: absolute;
            inset: -3px;
            border-radius: 999px;
            border: 1px solid #12B76A;
            animation: trPulse 1.6s ease-out infinite;
        }

        .tr-page .driver-title {
            font-size: 12px;
        }

        .tr-page .vehicle {
            font-size: 10px;
        }

        .tr-page .progress-text {
            font-size: 10px;
        }

        .tr-page .progress-bar {
            overflow: hidden;
        }

        .tr-page .progress-fill {
            transition: width .4s ease;
        }

        .tr-page .update-time {
            font-size: 12px;
        }

        .tr-page .gps {
            font-size: 10px;
        }

        .tr-page .timeline-button {
            transition: transform .16s ease, box-shadow .18s ease, background-color .18s ease;
        }

        .tr-page .timeline-button:hover {
            transform: translateY(-1px);
            background: #EFF6FF;
            border-color: #B2CCFF;
            color: #155EEF;
            box-shadow: 0 6px 14px -6px rgba(21, 94, 239, .35);
        }

        /* ---------- Pagination ---------- */

        .tr-page .page-button {
            transition: background-color .18s ease, border-color .18s ease, transform .18s ease;
        }

        .tr-page .page-button:hover:not(.disabled) {
            background: #F9FAFB;
            border-color: #CBD5E1;
        }

        .tr-page .page-button.active {
            background: linear-gradient(135deg, #2A6BFF, #0B44C7);
            color: #FFFFFF;
            border-color: transparent;
            box-shadow: 0 4px 10px -3px rgba(21, 94, 239, .5);
        }

    </style>
</head>

<body class="bg-[#F8FAFC] text-[#101828] antialiased">

<div class="min-h-screen tr-page">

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

                    <h1
                        class="text-[22px] leading-7 font-semibold"
                    >
                        Live Tracking
                    </h1>

                    <p
                        class="mt-[3px] text-[12px] text-[#667085]"
                    >
                        Real-time monitoring of all in-progress shipments
                    </p>

                </div>


                <div class="flex items-center gap-[9px]">

                    <!-- Search -->

                    <div class="relative w-[290px]">

                        <svg
                            class="absolute left-3 top-1/2 -translate-y-1/2 w-[16px] h-[16px] text-[#98A2B3]"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            viewBox="0 0 24 24"
                        >
                            <circle cx="11" cy="11" r="7"/>

                            <path
                                stroke-linecap="round"
                                d="M20 20l-4-4"
                            />
                        </svg>

                        <input
                            type="text"
                            placeholder="Search cargo, drivers, refs..."
                            class="search-input"
                        >

                    </div>


                    <!-- Status -->

                    <button class="filter-button">

                        <span>
                            Status
                        </span>

                        <svg
                            class="filter-icon"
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


                    <!-- Route -->

                    <button class="filter-button">

                        <span>
                            Route
                        </span>

                        <svg
                            class="filter-icon"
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


                    <!-- Date -->

                    <button class="filter-button">

                        <span>
                            Date range
                        </span>

                        <svg
                            class="filter-icon"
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

                </div>

            </div>


            <!-- ================================================= -->
            <!-- STAT CARDS -->
            <!-- ================================================= -->

            <div class="grid grid-cols-4 gap-[14px] mt-[27px]">


                <!-- Total -->

                <div class="tracking-stat-card">

                    <div class="stat-icon blue">

                        <svg
                            class="w-5 h-5"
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

                            <circle cx="7" cy="18" r="2"/>
                            <circle cx="18" cy="18" r="2"/>
                        </svg>

                    </div>

                    <div>

                        <div class="stat-label">
                            Total in transit
                        </div>

                        <div class="stat-value">
                            6
                        </div>

                    </div>

                </div>


                <!-- Delayed -->

                <div class="tracking-stat-card">

                    <div class="stat-icon red">

                        <svg
                            class="w-5 h-5"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 3l9 16H3L12 3z"
                            />

                            <path
                                stroke-linecap="round"
                                d="M12 9v4"
                            />

                            <path
                                stroke-linecap="round"
                                d="M12 16h.01"
                            />
                        </svg>

                    </div>

                    <div>

                        <div class="stat-label">
                            Delayed shipments
                        </div>

                        <div class="stat-value">
                            2
                        </div>

                    </div>

                </div>


                <!-- Arriving -->

                <div class="tracking-stat-card">

                    <div class="stat-icon yellow">

                        <svg
                            class="w-5 h-5"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            viewBox="0 0 24 24"
                        >
                            <rect
                                x="4"
                                y="5"
                                width="16"
                                height="15"
                                rx="2"
                            />

                            <path
                                stroke-linecap="round"
                                d="M8 3v4"
                            />

                            <path
                                stroke-linecap="round"
                                d="M16 3v4"
                            />

                            <path
                                stroke-linecap="round"
                                d="M8 12h4"
                            />

                            <path
                                stroke-linecap="round"
                                d="M14 12h2"
                            />

                        </svg>

                    </div>

                    <div>

                        <div class="stat-label">
                            Arriving today
                        </div>

                        <div class="stat-value">
                            2
                        </div>

                    </div>

                </div>


                <!-- Documents -->

                <div class="tracking-stat-card">

                    <div class="stat-icon gray">

                        <svg
                            class="w-5 h-5"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M7 3h7l4 4v14H7V3z"
                            />

                            <path
                                stroke-linecap="round"
                                d="M14 3v5h5"
                            />

                            <circle cx="11" cy="15" r="2.5"/>

                            <path
                                stroke-linecap="round"
                                d="M13 17l2 2"
                            />

                        </svg>

                    </div>

                    <div>

                        <div class="stat-label">
                            Documents pending
                        </div>

                        <div class="stat-value">
                            6
                        </div>

                    </div>

                </div>

            </div>


            <!-- ================================================= -->
            <!-- ACTIVE SHIPMENTS -->
            <!-- ================================================= -->

            <div
                class="mt-[24px] bg-white border border-[#DDE3EC] rounded-[14px] overflow-hidden shadow-[0_1px_3px_rgba(16,24,40,0.08)]"
            >

                <!-- Card header -->

                <div
                    class="h-[51px] px-[19px] flex items-center justify-between border-b border-[#E4E7EC]"
                >

                    <div class="text-[14px] font-semibold">
                        Active shipments
                    </div>


                    <div class="flex items-center gap-2">

                        <span
                            class="tr-live-dot w-[8px] h-[8px] bg-[#12B76A] rounded-full"
                        ></span>

                        <span class="text-[11px] text-[#667085]">
                            Live feed
                        </span>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- TABLE HEADER -->
                <!-- ================================================= -->

                <div
                    class="h-[40px] bg-[#F9FAFB] border-b border-[#E4E7EC] grid grid-cols-[1.35fr_1.2fr_1.45fr_.8fr_1fr_1fr] items-center px-[19px]"
                >

                    <div class="table-heading">
                        ROUTE
                    </div>

                    <div class="table-heading">
                        DRIVER
                    </div>

                    <div class="table-heading">
                        PROGRESS
                    </div>

                    <div class="table-heading">
                        LAST UPDATE
                    </div>

                    <div class="table-heading">
                        LAST GPS
                    </div>

                    <div class="table-heading text-right">
                        ACTIONS
                    </div>

                </div>


                <!-- ================================================= -->
                <!-- ROW 1 -->
                <!-- ================================================= -->

                <div class="tracking-row">

                    <!-- Route -->

                    <div>

                        <div class="route-title">

                            <span class="online-dot"></span>

                            <svg
                                class="route-svg"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    d="M5 6h5l3 6h6"
                                />

                                <circle cx="5" cy="6" r="2"/>
                                <circle cx="19" cy="12" r="2"/>
                            </svg>

                            Prague → Vienna

                        </div>

                        <div class="cargo-code">
                            CG-2044
                        </div>

                    </div>


                    <!-- Driver -->

                    <div>

                        <div class="driver-title">

                            <svg
                                class="truck-small"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linejoin="round"
                                    d="M3 6h11v10H3V6z"
                                />

                                <path
                                    stroke-linejoin="round"
                                    d="M14 10h4l3 3v3h-7v-6z"
                                />

                                <circle cx="7" cy="18" r="2"/>
                                <circle cx="18" cy="18" r="2"/>
                            </svg>

                            Tomas Novak

                        </div>

                        <div class="vehicle">
                            Scania R450 · 3B7-921
                        </div>

                    </div>


                    <!-- Progress -->

                    <div>

                        <div class="progress-top">

                            <span class="progress-badge">
                                <span></span>
                                In progress
                            </span>

                            <span class="progress-text">
                                7/9 — Approaching delivery
                            </span>

                        </div>

                        <div class="progress-bar">
                            <div
                                class="progress-fill"
                                style="width: 78%"
                            ></div>
                        </div>

                    </div>


                    <!-- Last update -->

                    <div>

                        <div class="update-time">
                            3 min ago
                        </div>

                    </div>


                    <!-- GPS -->

                    <div class="gps">

                        <svg
                            class="w-[13px] h-[13px]"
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

                        48.208, 16.374

                    </div>


                    <!-- Action -->

                    <div class="timeline-cell">

                        <button class="timeline-button">

                            <svg
                                class="w-[13px] h-[13px]"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                viewBox="0 0 24 24"
                            >
                                <circle cx="12" cy="12" r="8"/>

                                <path
                                    stroke-linecap="round"
                                    d="M8 12h8"
                                />

                                <path
                                    stroke-linecap="round"
                                    d="M12 8v8"
                                />
                            </svg>

                            View timeline

                        </button>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- ROW 2 -->
                <!-- ================================================= -->

                <div class="tracking-row">

                    <div>

                        <div class="route-title">

                            <span class="online-dot"></span>

                            <svg class="route-svg" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M5 6h5l3 6h6"/>
                                <circle cx="5" cy="6" r="2"/>
                                <circle cx="19" cy="12" r="2"/>
                            </svg>

                            Rotterdam → Munich

                        </div>

                        <div class="cargo-code">
                            CG-2028
                        </div>

                    </div>


                    <div>

                        <div class="driver-title">

                            <svg class="truck-small" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                <path stroke-linejoin="round" d="M3 6h11v10H3V6z"/>
                                <path stroke-linejoin="round" d="M14 10h4l3 3v3h-7v-6z"/>
                                <circle cx="7" cy="18" r="2"/>
                                <circle cx="18" cy="18" r="2"/>
                            </svg>

                            Hans Vogel

                        </div>

                        <div class="vehicle">
                            DAF XF · MU-2043
                        </div>

                    </div>


                    <div>

                        <div class="progress-top">

                            <span class="progress-badge">
                                <span></span>
                                In progress
                            </span>

                            <span class="progress-text">
                                4/9 — Loaded
                            </span>

                        </div>

                        <div class="progress-bar">
                            <div
                                class="progress-fill"
                                style="width: 45%"
                            ></div>
                        </div>

                    </div>


                    <div class="update-time">
                        6 min ago
                    </div>


                    <div class="gps">

                        <svg class="w-[13px] h-[13px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.3 7-11a7 7 0 10-14 0c0 5.7 7 11 7 11z"/>
                            <circle cx="12" cy="10" r="2"/>
                        </svg>

                        51.948, 4.126

                    </div>


                    <div class="timeline-cell">

                        <button class="timeline-button">
                            ◉
                            View timeline
                        </button>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- ROW 3 -->
                <!-- ================================================= -->

                <div class="tracking-row">

                    <div>

                        <div class="route-title">

                            <span class="online-dot"></span>

                            <svg class="route-svg" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M5 6h5l3 6h6"/>
                                <circle cx="5" cy="6" r="2"/>
                                <circle cx="19" cy="12" r="2"/>
                            </svg>

                            Istanbul → Sofia

                        </div>

                        <div class="cargo-code">
                            CG-2035
                        </div>

                    </div>


                    <div>

                        <div class="driver-title">

                            <svg class="truck-small" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                <path stroke-linejoin="round" d="M3 6h11v10H3V6z"/>
                                <path stroke-linejoin="round" d="M14 10h4l3 3v3h-7v-6z"/>
                                <circle cx="7" cy="18" r="2"/>
                                <circle cx="18" cy="18" r="2"/>
                            </svg>

                            Ivan Petrov

                        </div>

                        <div class="vehicle">
                            MAN TGX · 34-ABC-11
                        </div>

                    </div>


                    <div>

                        <div class="progress-top">

                            <span class="progress-badge">
                                <span></span>
                                In progress
                            </span>

                            <span class="progress-text">
                                6/9 — At border
                            </span>

                        </div>

                        <div class="progress-bar">

                            <div
                                class="progress-fill"
                                style="width: 67%"
                            ></div>

                        </div>

                    </div>


                    <div class="update-time">
                        12 min ago
                    </div>


                    <div class="gps">

                        <svg class="w-[13px] h-[13px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.3 7-11a7 7 0 10-14 0c0 5.7 7 11 7 11z"/>
                            <circle cx="12" cy="10" r="2"/>
                        </svg>

                        41.717, 26.356

                    </div>


                    <div class="timeline-cell">

                        <button class="timeline-button">
                            ◉
                            View timeline
                        </button>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- ROW 4 -->
                <!-- ================================================= -->

                <div class="tracking-row">

                    <div>

                        <div class="route-title">

                            <span class="online-dot"></span>

                            <svg class="route-svg" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M5 6h5l3 6h6"/>
                                <circle cx="5" cy="6" r="2"/>
                                <circle cx="19" cy="12" r="2"/>
                            </svg>

                            Bergen → Lyon

                        </div>

                        <div class="cargo-code">
                            CG-2038
                        </div>

                    </div>


                    <div>

                        <div class="driver-title">

                            <svg class="truck-small" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                <path stroke-linejoin="round" d="M3 6h11v10H3V6z"/>
                                <path stroke-linejoin="round" d="M14 10h4l3 3v3h-7v-6z"/>
                                <circle cx="7" cy="18" r="2"/>
                                <circle cx="18" cy="18" r="2"/>
                            </svg>

                            Marek Kowalski

                        </div>

                        <div class="vehicle">
                            Mercedes Actros · KR-7712
                        </div>

                    </div>


                    <div>

                        <div class="progress-top">

                            <span class="progress-badge">
                                <span></span>
                                In progress
                            </span>

                            <span class="progress-text">
                                5/9 — On the way
                            </span>

                        </div>

                        <div class="progress-bar">

                            <div
                                class="progress-fill"
                                style="width: 55%"
                            ></div>

                        </div>

                    </div>


                    <div class="update-time">
                        41 min ago
                    </div>


                    <div class="gps">

                        <svg class="w-[13px] h-[13px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.3 7-11a7 7 0 10-14 0c0 5.7 7 11 7 11z"/>
                            <circle cx="12" cy="10" r="2"/>
                        </svg>

                        59.910, 10.750

                    </div>


                    <div class="timeline-cell">

                        <button class="timeline-button">
                            ◉
                            View timeline
                        </button>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- ROW 5 -->
                <!-- ================================================= -->

                <div class="tracking-row">

                    <div>

                        <div class="route-title">

                            <span class="online-dot"></span>

                            <svg class="route-svg" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M5 6h5l3 6h6"/>
                                <circle cx="5" cy="6" r="2"/>
                                <circle cx="19" cy="12" r="2"/>
                            </svg>

                            Madrid → Lisbon

                        </div>

                        <div class="cargo-code">
                            CG-2049
                        </div>

                    </div>


                    <div>

                        <div class="driver-title">

                            <svg class="truck-small" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                <path stroke-linejoin="round" d="M3 6h11v10H3V6z"/>
                                <path stroke-linejoin="round" d="M14 10h4l3 3v3h-7v-6z"/>
                                <circle cx="7" cy="18" r="2"/>
                                <circle cx="18" cy="18" r="2"/>
                            </svg>

                            Carlos Silva

                        </div>

                        <div class="vehicle">
                            Iveco S-Way · M-6621
                        </div>

                    </div>


                    <div>

                        <div class="progress-top">

                            <span class="progress-badge">
                                <span></span>
                                In progress
                            </span>

                            <span class="progress-text">
                                5/9 — On the way
                            </span>

                        </div>

                        <div class="progress-bar">

                            <div
                                class="progress-fill delayed"
                                style="width: 55%"
                            ></div>

                        </div>

                    </div>


                    <div>

                        <div class="update-time">
                            52 min ago
                        </div>

                        <div class="delayed">
                            ⚠ Delayed
                        </div>

                    </div>


                    <div class="gps">

                        <svg class="w-[13px] h-[13px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.3 7-11a7 7 0 10-14 0c0 5.7 7 11 7 11z"/>
                            <circle cx="12" cy="10" r="2"/>
                        </svg>

                        39.470, -6.371

                    </div>


                    <div class="timeline-cell">

                        <button class="timeline-button">
                            ◉
                            View timeline
                        </button>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- ROW 6 -->
                <!-- ================================================= -->

                <div class="tracking-row">

                    <div>

                        <div class="route-title">

                            <span class="offline-dot"></span>

                            <svg class="route-svg" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M5 6h5l3 6h6"/>
                                <circle cx="5" cy="6" r="2"/>
                                <circle cx="19" cy="12" r="2"/>
                            </svg>

                            Warsaw → Berlin

                        </div>

                        <div class="cargo-code">
                            CG-2047
                        </div>

                    </div>


                    <div>

                        <div class="driver-title">

                            <svg class="truck-small" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                <path stroke-linejoin="round" d="M3 6h11v10H3V6z"/>
                                <path stroke-linejoin="round" d="M14 10h4l3 3v3h-7v-6z"/>
                                <circle cx="7" cy="18" r="2"/>
                                <circle cx="18" cy="18" r="2"/>
                            </svg>

                            Piotr Zielinski

                        </div>

                        <div class="vehicle">
                            Volvo FH · WX-4821
                        </div>

                    </div>


                    <div>

                        <div class="progress-top">

                            <span class="progress-badge">
                                <span></span>
                                In progress
                            </span>

                            <span class="progress-text">
                                1/9 — Heading to pickup
                            </span>

                        </div>

                        <div class="progress-bar">

                            <div
                                class="progress-fill delayed"
                                style="width: 12%"
                            ></div>

                        </div>

                    </div>


                    <div>

                        <div class="update-time text-[#667085]">
                            1h 36m ago
                        </div>

                        <div class="delayed">
                            ⚠ Delayed
                        </div>

                    </div>


                    <div class="gps">

                        <svg class="w-[13px] h-[13px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.3 7-11a7 7 0 10-14 0c0 5.7 7 11 7 11z"/>
                            <circle cx="12" cy="10" r="2"/>
                        </svg>

                        52.230, 21.012

                    </div>


                    <div class="timeline-cell">

                        <button class="timeline-button">
                            ◉
                            View timeline
                        </button>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- PAGINATION -->
                <!-- ================================================= -->

                <div
                    class="h-[55px] border-t border-[#E4E7EC] flex items-center justify-between px-[19px]"
                >

                    <!-- Showing -->

                    <div class="text-[12px] text-[#667085]">

                        Showing

                        <span class="font-medium text-[#344054]">
                            1–6
                        </span>

                        of

                        <span class="font-medium text-[#344054]">
                            24
                        </span>

                        shipments

                    </div>


                    <!-- Pagination -->

                    <div class="flex items-center gap-2">

                        <span class="text-[12px] text-[#667085] mr-1">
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
