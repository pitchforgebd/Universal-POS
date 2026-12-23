<!-- Left side column. contains the logo and sidebar -->
<aside class="side-bar tw-relative tw-hidden tw-h-full tw-bg-white tw-w-64 xl:tw-w-64 lg:tw-flex lg:tw-flex-col tw-shrink-0">

    <!-- sidebar: style can be found in sidebar.less -->

    {{-- <a href="{{route('home')}}" class="logo">
		<span class="logo-lg">{{ Session::get('business.name') }}</span>
	</a> --}}

    @if (!empty($is_saas_panel))
        {{-- SaaS panel brand: the platform owner's console --}}
        <a href="{{ url('superadmin') }}"
            class="tw-flex tw-items-center tw-w-full tw-h-15 theme-logo-bg tw-shrink-0" title="{{ Session::get('business.name') }}">
            <span class="bk-mark" aria-hidden="true">
                {{-- stacked layers mark --}}
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 4l-8 4l8 4l8 -4l-8 -4" />
                    <path d="M4 12l8 4l8 -4" />
                    <path d="M4 16l8 4l8 -4" />
                </svg>
            </span>
            <span class="bk-brand">
                <p class="side-bar-heading">{{ Session::get('business.name') }}</p>
                <p class="bk-brand-sub">SaaS Console</p>
            </span>
        </a>
    @else
        <a href="{{route('home')}}"
            class="tw-flex tw-items-center tw-w-full tw-h-15 theme-logo-bg tw-shrink-0" title="{{ Session::get('business.name') }}">
            <span class="bk-mark" aria-hidden="true">
                {{-- storefront mark --}}
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 21l18 0" />
                    <path d="M3 7v1a3 3 0 0 0 6 0v-1m0 1a3 3 0 0 0 6 0v-1m0 1a3 3 0 0 0 6 0v-1h-18l2 -4h14l2 4" />
                    <path d="M5 21l0 -10.15" />
                    <path d="M19 21l0 -10.15" />
                    <path d="M9 21v-4a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2v4" />
                </svg>
            </span>
            <span class="bk-brand">
                <p class="side-bar-heading">{{ Session::get('business.name') }}</p>
                <p class="bk-brand-sub">{{ config('app.name') }}</p>
            </span>
        </a>
    @endif

    <!-- Sidebar Search -->
    <div class="tw-px-3 tw-pt-2 tw-pb-1 tw-border-r tw-border-gray-200 tw-shrink-0">
        <div class="tw-flex tw-items-center tw-gap-2.5 tw-px-3 tw-py-1.5 tw-rounded-lg tw-bg-gray-100 tw-border tw-border-gray-200">
            <svg class="tw-size-4 tw-shrink-0 tw-text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                <path d="M10 10m-7 0a7 7 0 1 0 14 0a7 7 0 1 0 -14 0"/>
                <path d="M21 21l-6 -6"/>
            </svg>
            <input type="text" id="sidebar-search" placeholder="{{ __('lang_v1.search_menu') }}"
                class="tw-grow tw-min-w-0 tw-bg-transparent tw-outline-none tw-border-none tw-text-sm tw-font-normal tw-text-gray-600 placeholder:tw-text-gray-400"
                autocomplete="off" />
            <button id="sidebar-search-clear" type="button" aria-label="Clear search"
                class="tw-hidden tw-shrink-0 tw-text-gray-400 hover:tw-text-gray-600 tw-transition-colors tw-duration-200">
                <svg class="tw-size-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                    <path d="M18 6l-12 12"/>
                    <path d="M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    <!-- Sidebar Menu -->
    {!! Menu::render('admin-sidebar-menu', 'adminltecustom') !!}

    <!-- No results message -->
    <p id="sidebar-no-results" class="tw-hidden tw-px-4 tw-py-3 tw-text-xs tw-text-gray-400 tw-text-center tw-border-r tw-border-gray-200">
        {{ __('lang_v1.no_menu_items_found') }}
    </p>

    <!-- /.sidebar-menu -->
    <!-- /.sidebar -->
</aside>

