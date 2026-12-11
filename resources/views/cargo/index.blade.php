<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>FreightFlow - Cargo</title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    <style>

        /* ============================================================= */
        /* CARGO INDEX — scoped refresh (does not affect other pages)     */
        /* ============================================================= */

        .cg-page {
            --cg-cols: 2.4fr 1.05fr 1fr 0.95fr 0.85fr 0.95fr 0.9fr 0.75fr 64px;
            --cg-border: #E4E9F2;
            --cg-gutter: 42px;
        }

        /* ---------- Create Cargo button ---------- */

        .cg-create-btn {
            background: linear-gradient(135deg, #2A6BFF 0%, #0B44C7 100%);
            box-shadow: 0 1px 2px rgba(16, 24, 40, .06), 0 10px 22px -8px rgba(21, 94, 239, .5);
            transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease;
        }

        .cg-create-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(16, 24, 40, .08), 0 16px 30px -8px rgba(21, 94, 239, .55);
        }

        .cg-create-btn:active {
            transform: translateY(0);
        }

        /* ---------- Stat cards ---------- */

        .cg-stat-card {
            position: relative;
            min-height: 88px;
            padding: 16px 18px;
            display: flex;
            align-items: center;
            gap: 14px;
            background: #FFFFFF;
            border: 1px solid var(--cg-border);
            border-radius: 16px;
            box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
            overflow: hidden;
            transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease;
        }

        .cg-stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 3px;
            background: var(--cg-accent, #155EEF);
            opacity: 0;
            transition: opacity .22s ease;
        }

        .cg-stat-card:hover {
            transform: translateY(-3px);
            border-color: #D7E4FF;
            box-shadow: 0 14px 28px -12px rgba(16, 24, 40, .18);
        }

        .cg-stat-card:hover::before {
            opacity: 1;
        }

        .cg-stat-card--blue { --cg-accent: #155EEF; }
        .cg-stat-card--red { --cg-accent: #F04438; }
        .cg-stat-card--yellow { --cg-accent: #F79009; }
        .cg-stat-card--gray { --cg-accent: #667085; }

        .cg-stat-icon {
            width: 44px;
            height: 44px;
            flex-shrink: 0;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform .25s ease, background-color .25s ease;
        }

        .cg-stat-card:hover .cg-stat-icon {
            transform: scale(1.08) rotate(-4deg);
        }

        .cg-stat-icon.blue { color: #155EEF; background: linear-gradient(135deg, #EAF1FF, #DCE9FF); }
        .cg-stat-icon.red { color: #F04438; background: linear-gradient(135deg, #FFF0F0, #FFE1E1); }
        .cg-stat-icon.yellow { color: #B54708; background: linear-gradient(135deg, #FFF4E5, #FFE8C2); }
        .cg-stat-icon.gray { color: #667085; background: linear-gradient(135deg, #F2F4F7, #E9ECF1); }

        .cg-stat-label {
            color: #667085;
            font-size: 13px;
        }

        .cg-stat-value {
            margin-top: 4px;
            color: #101828;
            font-size: 28px;
            line-height: 32px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        /* ---------- Toolbar (search + filters) ---------- */

        .cg-toolbar {
            transition: box-shadow .2s ease, border-color .2s ease;
        }

        .cg-toolbar:focus-within {
            border-color: #B2CCFF;
            box-shadow: 0 1px 3px rgba(16, 24, 40, .08), 0 0 0 4px rgba(21, 94, 239, .08);
        }

        .cg-search-input {
            transition: border-color .2s ease, box-shadow .2s ease, background-color .2s ease;
        }

        .cg-search-input:focus {
            border-color: #98B7F5;
            box-shadow: 0 0 0 3px rgba(21, 94, 239, .10);
        }

        .cg-filter-btn {
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 0 12px;
            flex-shrink: 0;
            border: 1px solid var(--cg-border);
            border-radius: 9px;
            background: #FFFFFF;
            color: #344054;
            font-size: 13px;
            font-weight: 500;
            white-space: nowrap;
            transition: border-color .18s ease, background-color .18s ease, box-shadow .18s ease;
        }

        .cg-filter-btn:hover {
            background: #F9FAFB;
            border-color: #CBD5E1;
        }

        .cg-filter-btn:focus-visible {
            outline: none;
            border-color: #98B7F5;
            box-shadow: 0 0 0 3px rgba(21, 94, 239, .10);
        }

        .cg-filter-icon {
            width: 14px;
            height: 14px;
            color: #98A2B3;
            transition: transform .18s ease;
        }

        .cg-filter-btn:hover .cg-filter-icon {
            transform: translateY(1px);
        }

        /* ---------- Table shell ---------- */

        .cg-table-wrap {
            border: 1px solid var(--cg-border);
            border-radius: 16px;
            overflow: hidden;
            background: #FFFFFF;
            box-shadow: 0 1px 2px rgba(16, 24, 40, .04), 0 16px 36px -20px rgba(16, 24, 40, .12);
        }

        .cg-table-head {
            height: 42px;
            display: grid;
            grid-template-columns: var(--cg-cols);
            align-items: center;
            padding: 0 20px;
            background: #F8FAFC;
            border-bottom: 1px solid var(--cg-border);
            color: #667085;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .6px;
        }

        .cg-row {
            min-height: 72px;
            display: grid;
            grid-template-columns: var(--cg-cols);
            align-items: center;
            padding: 0 20px;
            border-top: 1px solid #EEF2F6;
            background: #FFFFFF;
            animation: cgFadeIn .3s ease both;
            transition: background-color .18s ease, box-shadow .18s ease;
        }

        .cg-row:first-child {
            border-top: none;
        }

        .cg-row:hover {
            background: #F8FBFF;
            box-shadow: inset 3px 0 0 #155EEF;
            position: relative;
            z-index: 1;
        }

        @keyframes cgFadeIn {
            from { opacity: 0; transform: translateY(4px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .cg-icon {
            width: 38px;
            height: 38px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            background: linear-gradient(135deg, #F1F6FF, #E4EDFF);
            color: #155EEF;
            transition: transform .2s ease, background-color .2s ease;
        }

        .cg-row:hover .cg-icon {
            transform: scale(1.08) rotate(-3deg);
            background: linear-gradient(135deg, #E5EFFF, #D6E4FF);
        }

        .cg-name {
            font-size: 14px;
            font-weight: 600;
            color: #101828;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            transition: color .18s ease;
        }

        .cg-row:hover .cg-name {
            color: #155EEF;
        }

        .cg-route {
            margin-top: 4px;
            display: flex;
            align-items: center;
            gap: 4px;
            color: #667085;
            font-size: 12px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .cg-route span {
            color: #98A2B3;
        }

        .cg-route small {
            margin-left: 6px;
            padding: 1px 6px;
            border-radius: 999px;
            background: #F2F4F7;
            color: #98A2B3;
            font-size: 10px;
            letter-spacing: .3px;
        }

        .cg-value {
            color: #344054;
            font-size: 13px;
            font-weight: 600;
        }

        .cg-sub {
            margin-top: 3px;
            color: #98A2B3;
            font-size: 12px;
        }

        .cg-price {
            color: #101828;
            font-size: 14px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            transition: color .18s ease;
        }

        .cg-row:hover .cg-price {
            color: #155EEF;
        }

        .cg-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 24px;
            padding: 0 10px;
            border-radius: 999px;
            border: 1px solid transparent;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .cg-badge::before {
            content: '';
            width: 6px;
            height: 6px;
            flex-shrink: 0;
            border-radius: 999px;
            background: currentColor;
        }

        .cg-row:hover .cg-badge {
            transform: translateY(-1px);
        }

        .cg-badge--open { color: #155EEF; background: #EFF6FF; border-color: #B2CCFF; }
        .cg-badge--assigned { color: #7F56D9; background: #F5F3FF; border-color: #D9D6FE; }
        .cg-badge--progress { color: #B54708; background: #FFF7E8; border-color: #FEDF89; }
        .cg-badge--delivered { color: #027A48; background: #ECFDF3; border-color: #ABEFC6; }
        .cg-badge--cancelled { color: #667085; background: #F2F4F7; border-color: #D0D5DD; }
        .cg-badge--standard { color: #344054; background: #F8FAFC; border-color: #D0D5DD; }
        .cg-badge--premium { color: #B45309; background: #FFFBEB; border-color: #FDE68A; }

        .cg-app-count {
            width: 28px;
            height: 28px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            background: #EEF4FF;
            color: #155EEF;
            font-size: 12px;
            font-weight: 700;
            transition: transform .2s ease, background-color .2s ease;
        }

        .cg-row:hover .cg-app-count {
            transform: scale(1.1);
            background: #DBE8FF;
        }

        .cg-views {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #667085;
            font-size: 13px;
            font-variant-numeric: tabular-nums;
        }

        .cg-views svg {
            transition: transform .2s ease, color .2s ease;
        }

        .cg-row:hover .cg-views svg {
            color: #155EEF;
            transform: scale(1.12);
        }

        .cg-more {
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            color: #98A2B3;
            transition: background-color .18s ease, color .18s ease, transform .18s ease;
        }

        .cg-more:hover {
            background: #EFF6FF;
            color: #155EEF;
            transform: translateY(-1px);
        }

        /* ---------- Empty / loading states ---------- */

        .cg-state {
            padding: 56px 20px;
            text-align: center;
            color: #667085;
            font-size: 13px;
        }

        .cg-state-icon {
            width: 44px;
            height: 44px;
            margin: 0 auto 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: #F2F6FA;
            color: #98A2B3;
        }

        .cg-spinner {
            width: 22px;
            height: 22px;
            margin: 0 auto 14px;
            border: 2px solid #E4E7EC;
            border-top-color: #155EEF;
            border-radius: 50%;
            animation: cgSpin .7s linear infinite;
        }

        @keyframes cgSpin {
            to { transform: rotate(360deg); }
        }

        /* ---------- Pagination ---------- */

        .cg-select {
            transition: border-color .18s ease, box-shadow .18s ease;
        }

        .cg-select:focus {
            outline: none;
            border-color: #98B7F5;
            box-shadow: 0 0 0 3px rgba(21, 94, 239, .10);
        }

        .cg-page-btn {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--cg-border);
            border-radius: 8px;
            background: #FFFFFF;
            color: #344054;
            font-size: 13px;
            font-weight: 500;
            transition: background-color .18s ease, border-color .18s ease, color .18s ease, transform .18s ease;
        }

        .cg-page-btn:hover:not(:disabled) {
            background: #F9FAFB;
            border-color: #CBD5E1;
        }

        .cg-page-btn:active:not(:disabled) {
            transform: scale(.94);
        }

        .cg-page-btn.active {
            background: linear-gradient(135deg, #2A6BFF, #0B44C7);
            color: #FFFFFF;
            border-color: transparent;
            box-shadow: 0 4px 10px -3px rgba(21, 94, 239, .5);
        }

        .cg-page-btn:disabled {
            color: #D0D5DD;
            background: #FCFCFD;
            cursor: not-allowed;
        }

        /* ---------- Responsive ---------- */

        @media (max-width: 1250px) {
            .cg-page {
                --cg-cols: 2.1fr 1fr 0.95fr 0.9fr 0.8fr 0.9fr 0.85fr 0.7fr 56px;
            }
        }

        @media (max-width: 900px) {
            .cg-overflow {
                overflow-x: auto;
            }

            .cg-table-head,
            .cg-row {
                min-width: 980px;
            }
        }

    </style>
</head>

<body class="bg-[#F8FAFC] text-[#101828] antialiased">

<div class="min-h-screen cg-page">

    <!-- ========================================= -->
    <!-- HEADER -->
    <!-- ========================================= -->

    <x-cargo.navbar></x-cargo.navbar>


    <!-- ========================================= -->
    <!-- SIDEBAR -->
    <!-- ========================================= -->

    <x-cargo.sidebar></x-cargo.sidebar>

    <!-- ========================================= -->
    <!-- MAIN -->
    <!-- ========================================= -->

    <main class="ml-[218px] pt-[69px] min-h-screen">

        <div class="px-[42px] py-[31px]">

            <!-- Page heading -->
            <div class="flex items-start justify-between">

                <div>

                    <h1 class="text-[24px] leading-8 font-semibold text-[#101828]">
                        Cargo
                    </h1>

                    <p class="mt-1 text-[14px] text-[#667085]">
                        Manage and track all your cargo listings.
                    </p>

                </div>


                <!-- Create cargo -->
                <a href="{{ route('cargo.create') }}"
                    class="cg-create-btn h-[40px] px-[18px] rounded-[10px] text-white text-[14px] font-semibold flex items-center gap-2"
                >

                    <svg
                        class="w-[15px] h-[15px]"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <path stroke-linecap="round" d="M12 5v14"/>
                        <path stroke-linecap="round" d="M5 12h14"/>
                    </svg>

                    Create Cargo

                </a>

            </div>

            <!-- ================================================= -->
            <!-- STAT CARDS -->
            <!-- ================================================= -->

            <div class="grid grid-cols-4 gap-[14px] mt-[27px]">


                <!-- Total -->

                <div class="cg-stat-card cg-stat-card--blue">

                    <div class="cg-stat-icon blue">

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
                                d="M12 3v18m9-9H3"
                            />
                        </svg>

                    </div>

                    <div>

                        <div class="cg-stat-label">
                            Open
                        </div>

                        <div class="cg-stat-value">
                            6
                        </div>

                    </div>

                </div>


                <!-- Delayed -->

                <div class="cg-stat-card cg-stat-card--red">

                    <div class="cg-stat-icon red">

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

                        <div class="cg-stat-label">
                            Assigned
                        </div>

                        <div class="cg-stat-value">
                            2
                        </div>

                    </div>

                </div>


                <!-- Arriving -->

                <div class="cg-stat-card cg-stat-card--yellow">

                    <div class="cg-stat-icon yellow">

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

                        <div class="cg-stat-label">
                            In Progress
                        </div>

                        <div class="cg-stat-value">
                            2
                        </div>

                    </div>

                </div>


                <!-- Documents -->

                <div class="cg-stat-card cg-stat-card--gray">

                    <div class="cg-stat-icon gray">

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
                                d="M12 3v18m9-9H3"
                            />
                        </svg>

                    </div>

                    <div>

                        <div class="cg-stat-label">
                            Cancel
                        </div>

                        <div class="cg-stat-value">
                            6
                        </div>

                    </div>

                </div>


            </div>




            <!-- ========================================= -->
            <!-- SEARCH + FILTERS -->
            <!-- ========================================= -->

            <div
                class="cg-toolbar cg-flush mt-[28px] h-[60px] bg-white border border-[#DDE3EC] rounded-[14px] shadow-[0_1px_3px_rgba(16,24,40,0.08)] p-[10px] flex items-center gap-[9px]"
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
                        class="cg-search-input w-full h-[38px] rounded-[9px] border border-[#DDE3EC] bg-white pl-[38px] pr-3 text-[13px] text-[#101828] outline-none placeholder:text-[#98A2B3]"
                    >

                </div>


                <!-- Filter -->
                <button class="cg-filter-btn w-[116px]">
                    Status
                    <svg class="cg-filter-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                    </svg>
                </button>


                <button class="cg-filter-btn w-[135px]">
                    Cargo Class
                    <svg class="cg-filter-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                    </svg>
                </button>


                <button class="cg-filter-btn w-[144px]">
                    Transport Type
                    <svg class="cg-filter-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                    </svg>
                </button>


                <button class="cg-filter-btn w-[136px]">
                    Date range
                    <svg class="cg-filter-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                    </svg>
                </button>

            </div>


            <!-- ========================================= -->
            <!-- CARGO TABLE -->
            <!-- ========================================= -->

            <div class="cg-table-wrap cg-flush mt-[17px] cg-overflow">

                <!-- Table header -->
                <div class="cg-table-head">

                    <div>CARGO LISTING</div>
                    <div>WEIGHT / VOLUME</div>
                    <div>LOADING DATE</div>
                    <div>PRICE</div>
                    <div>CLASS</div>
                    <div>STATUS</div>
                    <div>APPLICATIONS</div>
                    <div>VIEWS</div>
                    <div>ACTIONS</div>

                </div>

                <div id="cargo-list">
                    <!-- Cargo rows will be rendered by JavaScript -->
                </div>


                <!-- ========================================= -->
                <!-- PAGINATION -->
                <!-- ========================================= -->

                <div
                    class="cg-pager h-[55px] border-t border-[#E4E7EC] flex items-center justify-between pr-[19px]"
                >

                    <div id="pagination-info" class="text-[13px] text-[#667085]">
                        Showing 0–0 of 0 listings
                    </div>

                    <div class="flex items-center gap-2">

                        <span class="text-[13px] text-[#667085] mr-1">
                            Rows per page
                        </span>

                        <select
                            id="rows-per-page"
                            class="cg-select h-[30px] min-w-[60px] px-2 rounded-[8px] border border-[#DDE3EC] bg-white text-[13px]"
                        >
                            <option value="8">8</option>
                            <option value="15">15</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>


                        <button id="prev-page" class="cg-page-btn">
                            ‹
                        </button>

                        <div id="page-numbers" class="flex items-center gap-2"></div>

                        <button id="next-page" class="cg-page-btn">
                            ›
                        </button>

                    </div>

                </div>

            </div>

        </div>

    </main>

</div>
<script>
    document.addEventListener('DOMContentLoaded', () => {

        const API_URL = '/api/cargos';
        const token = localStorage.getItem('organization_token');

        const cargoList = document.getElementById('cargo-list');
        const paginationInfo = document.getElementById('pagination-info');
        const pageNumbers = document.getElementById('page-numbers');

        const prevPage = document.getElementById('prev-page');
        const nextPage = document.getElementById('next-page');

        const rowsPerPageSelect = document.getElementById('rows-per-page');

        let cargos = [];
        let currentPage = 1;
        let rowsPerPage = 8;

        async function loadCargos() {

            cargoList.innerHTML = `
                <div class="cg-state">
                    <div class="cg-spinner"></div>
                    Loading cargos...
                </div>
            `;

            try {

                const response = await fetch(API_URL, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'Authorization': `Bearer ${token}`,
                    }
                });

                if (!response.ok) {
                    throw new Error(`HTTP error: ${response.status}`);
                }

                const result = await response.json();

                cargos = result.data ?? [];

                renderCargos();

            } catch (error) {

                console.error('Cargo API error:', error);

                cargoList.innerHTML = `
                    <div class="cg-state" style="color:#F04438">
                        Failed to load cargos.
                    </div>
                `;
            }
        }


        function renderCargos() {

            const start = (currentPage - 1) * rowsPerPage;
            const end = start + rowsPerPage;

            const pageCargos = cargos.slice(start, end);

            if (pageCargos.length === 0) {

                cargoList.innerHTML = `
                    <div class="cg-state">
                        <div class="cg-state-icon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                <path stroke-linejoin="round" d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/>
                                <path stroke-linejoin="round" d="M4 7.5l8 4.5 8-4.5"/>
                                <path d="M12 12v9"/>
                            </svg>
                        </div>
                        No cargos found.
                    </div>
                `;

                updatePagination();

                return;
            }

            cargoList.innerHTML = pageCargos
                .map((cargo, index) => createCargoRow(cargo, index))
                .join('');

            updatePagination();
        }


        function createCargoRow(cargo, index) {

            const fromCity = cargo.from?.city?.name ?? '-';
            const toCity = cargo.to?.city?.name ?? '-';

            const weight = formatNumber(cargo.weight);
            const volume = formatNumber(cargo.volume);

            const loadingDate = formatDate(cargo.loading_date);

            const price = formatNumber(cargo.price);

            const currency = cargo.currency?.code ?? '';

            const cargoClass = cargo.cargo_class ?? '-';
            const status = cargo.status ?? '-';

            const delay = Math.min(index, 8) * 30;

            return `
                <div class="cg-row" style="animation-delay:${delay}ms">

                    <!-- Cargo listing -->

                    <div class="flex items-center gap-3 min-w-0">

                        <div class="cg-icon">

                            <svg
                                class="w-[15px] h-[15px]"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.6"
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

                                <path d="M12 12v9"/>
                            </svg>

                        </div>

                        <div class="min-w-0">

                            <div class="cg-name">
                                ${escapeHtml(cargo.name)}
                            </div>

                            <div class="cg-route">

                                ${escapeHtml(fromCity)}

                                <span>→</span>

                                ${escapeHtml(toCity)}

                                <small>
                                    CG-${cargo.id}
                                </small>

                            </div>

                        </div>

                    </div>


                    <!-- Weight / Volume -->

                    <div>

                        <div class="cg-value">
                            ${weight} kg
                        </div>

                        <div class="cg-sub">
                            ${volume} m³
                        </div>

                    </div>


                    <!-- Loading date -->

                    <div class="cg-value">
                        ${loadingDate}
                    </div>


                    <!-- Price -->

                    <div>

                        <div class="cg-price">
                            ${price}
                        </div>

                        <div class="cg-sub">
                            ${escapeHtml(currency)}
                        </div>

                    </div>


                    <!-- Class -->

                    <div>

                        <span class="cg-badge ${getClassBadge(cargoClass)}">
                            ${formatText(cargoClass)}
                        </span>

                    </div>


                    <!-- Status -->

                    <div>

                        <span class="cg-badge ${getStatusBadge(status)}">
                            ${formatText(status)}
                        </span>

                    </div>


                    <!-- Applications -->

                    <div>

                        <span class="cg-app-count">
                            0
                        </span>

                    </div>


                    <!-- Views -->

                    <div class="cg-views">

                        <svg
                            class="w-[14px] h-[14px]"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12z"
                            />

                            <circle
                                cx="12"
                                cy="12"
                                r="2.5"
                            />
                        </svg>

                        0

                    </div>


                    <!-- Actions -->

                    <a
                        href="/cargo/show/${cargo.id}"
                        class="cg-more"
                    >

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
                                d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6z"
                            />

                            <circle
                                cx="12"
                                cy="12"
                                r="2.5"
                            />

                        </svg>

                    </a>

                </div>
            `;
        }


        function updatePagination() {

            const total = cargos.length;

            const start = total === 0
                ? 0
                : (currentPage - 1) * rowsPerPage + 1;

            const end = Math.min(
                currentPage * rowsPerPage,
                total
            );

            paginationInfo.innerHTML = `
                Showing
                <span class="font-medium">${start}–${end}</span>
                of
                <span class="font-medium">${total}</span>
                listings
            `;


            const totalPages = Math.ceil(total / rowsPerPage);

            pageNumbers.innerHTML = '';

            for (let i = 1; i <= totalPages; i++) {

                const button = document.createElement('button');

                button.className =
                    `cg-page-btn ${i === currentPage ? 'active' : ''}`;

                button.textContent = i;

                button.addEventListener('click', () => {

                    currentPage = i;

                    renderCargos();

                });

                pageNumbers.appendChild(button);
            }


            prevPage.disabled = currentPage === 1;

            nextPage.disabled =
                currentPage === totalPages || totalPages === 0;
        }


        prevPage.addEventListener('click', () => {

            if (currentPage > 1) {

                currentPage--;

                renderCargos();
            }

        });


        nextPage.addEventListener('click', () => {

            const totalPages =
                Math.ceil(cargos.length / rowsPerPage);

            if (currentPage < totalPages) {

                currentPage++;

                renderCargos();
            }

        });


        rowsPerPageSelect.addEventListener('change', () => {

            rowsPerPage = Number(rowsPerPageSelect.value);

            currentPage = 1;

            renderCargos();

        });


        function formatNumber(value) {

            if (value === null || value === undefined) {
                return '-';
            }

            return Number(value).toLocaleString('en-US', {
                maximumFractionDigits: 2
            });
        }


        function formatDate(date) {

            if (!date) {
                return '-';
            }

            const d = new Date(date);

            return d.toLocaleDateString('en-US', {
                month: 'short',
                day: '2-digit',
                year: 'numeric'
            });
        }


        function formatText(value) {

            if (!value) {
                return '-';
            }

            return value
                .replaceAll('_', ' ')
                .replace(/\b\w/g, char => char.toUpperCase());
        }


        function getClassBadge(value) {

            switch (value) {

                case 'premium':
                    return 'cg-badge--premium';

                case 'standard':
                default:
                    return 'cg-badge--standard';
            }
        }


        function getStatusBadge(value) {

            switch (value) {

                case 'open':
                    return 'cg-badge--open';

                case 'assigned':
                    return 'cg-badge--assigned';

                case 'in_progress':
                    return 'cg-badge--progress';

                case 'delivered':
                    return 'cg-badge--delivered';

                case 'cancelled':
                case 'canceled':
                    return 'cg-badge--cancelled';

                default:
                    return 'cg-badge--standard';
            }
        }


        function escapeHtml(value) {

            if (value === null || value === undefined) {
                return '';
            }

            return String(value)
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');
        }


        // Load API
        loadCargos();

    });
</script>
</body>
</html>
