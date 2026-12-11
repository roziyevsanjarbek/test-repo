<aside
    class="fixed top-[69px] bottom-0 left-0 w-[218px] bg-white border-r border-[#E4E7EC]"
>

    <div class="px-5 pt-7">

        <!-- Workspace -->
        <div class="mb-8">

            <div class="px-[10px] mb-3 text-[10px] tracking-[1.5px] font-semibold text-[#98A2B3]">
                WORKSPACE
            </div>


            <!-- cargo active -->
            <a
                href="{{ route('cargo.index') }}"
                class="h-9 flex items-center gap-3 px-[10px] rounded-[10px] {{ Route::is('cargo.index') ? 'bg-[#EEF5FF] text-[#155EEF]' : 'hover:bg-[#F8FAFC]' }}"
            >

                <svg
                    class="w-[15px] h-[15px]"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    viewBox="0 0 24 24"
                >
                    <path stroke-linejoin="round"
                          d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/>
                    <path stroke-linejoin="round"
                          d="M4 7.5l8 4.5 8-4.5"/>
                    <path stroke-linecap="round"
                          d="M12 12v9"/>
                </svg>

                <span class="text-[13px] font-semibold">
                        Cargo
                    </span>

            </a>


            <!-- Applications -->
            <a
                href="{{ route('cargo.applications') }}"
                class="h-9 flex items-center gap-3 px-[10px] rounded-[10px] {{ Route::is('cargo.applications') ? 'bg-[#EEF5FF] text-[#155EEF]' : 'hover:bg-[#F8FAFC]' }}"
            >

                <svg
                    class="w-[15px] h-[15px]"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    viewBox="0 0 24 24"
                >
                    <path stroke-linecap="round" d="M8 6h13"/>
                    <path stroke-linecap="round" d="M8 12h13"/>
                    <path stroke-linecap="round" d="M8 18h13"/>
                    <path stroke-linecap="round" d="M3 6h.01"/>
                    <path stroke-linecap="round" d="M3 12h.01"/>
                    <path stroke-linecap="round" d="M3 18h.01"/>
                </svg>

                <span class="text-[13px]">
                        Applications
                    </span>

            </a>


            <!-- Tracking -->
            <a
                href="{{ route('cargo.tracking') }}"
                class="h-9 flex items-center gap-3 px-[10px] rounded-[10px] {{ Route::is('cargo.tracking') ? 'bg-[#EEF5FF] text-[#155EEF]' : 'hover:bg-[#F8FAFC]' }}"
            >

                <svg
                    class="w-[15px] h-[15px]"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    viewBox="0 0 24 24"
                >
                    <rect x="3" y="6" width="13" height="10" rx="1"/>
                    <path stroke-linecap="round" d="M16 9h3l2 3v4h-5V9z"/>
                    <circle cx="7" cy="18" r="2"/>
                    <circle cx="18" cy="18" r="2"/>
                </svg>

                <span class="text-[13px]">
                        Tracking
                    </span>

            </a>

        </div>


        <!-- Manage -->
        <div>

            <div class="px-[10px] mb-3 text-[10px] tracking-[1.5px] font-semibold text-[#98A2B3]">
                MANAGE
            </div>


            <a
{{--                href="{{ route('cargo.organizations') }}"--}}
                class="h-9 flex items-center px-[10px] rounded-[10px] text-[#667085] hover:bg-[#F8FAFC]"
            >
                    <span class="text-[13px]">
                        Organizations
                    </span>
            </a>


            <a
                href="#"
                class="h-9 mt-2 flex items-center px-[10px] rounded-[10px] text-[#667085] hover:bg-[#F8FAFC]"
            >
                    <span class="text-[13px]">
                        Settings
                    </span>
            </a>

        </div>

    </div>

</aside>
