@extends('layouts.app')
@section('title', __('superadmin::lang.superadmin') . ' | ' . __('superadmin::lang.frontend_pages'))

@section('content')

<div class="sc-page">
    <header class="sc-head">
        <div><h1>@lang('superadmin::saas.public_pages')</h1><p>@lang('superadmin::saas.pages_sub')</p></div>
        <div class="sc-actions"><a class="sc-btn sc-btn--primary" href="{{ url('superadmin/frontend-pages/create') }}">@include('superadmin::layouts.partials.icon', ['name' => 'plus']) @lang('superadmin::saas.add_page')</a></div>
    </header>
    <section class="sc-panel">
        @if ($pages->isEmpty())
            <p class="sc-empty">@lang('superadmin::saas.no_pages')</p>
        @else
            <ul class="sc-list">
                @foreach ($pages as $page)
                    <li class="page_details">
                        <div><strong style="font-weight:500">{{ $page->title }}</strong><span class="sc-sub">{{ url('page/' . $page->slug) }}</span></div>
                        <div class="sc-actions">
                            <span class="sc-chip {{ $page->is_shown == 1 ? 'sc-chip--active' : '' }}">{{ $page->is_shown == 1 ? __('superadmin::lang.visible') : __('superadmin::lang.hidden') }}</span>
                            <a class="sc-btn sc-btn--sm" href="{{ url('page/' . $page->slug) }}" target="_blank" rel="noopener">@lang('superadmin::saas.open')</a>
                            <a class="sc-btn sc-btn--sm" href="{{ action([\Modules\Superadmin\Http\Controllers\PageController::class, 'edit'], [$page->id]) }}">@lang('superadmin::saas.edit')</a>
                            <a class="sc-btn sc-btn--sm sc-btn--danger delete_page" href="{{ action([\Modules\Superadmin\Http\Controllers\PageController::class, 'destroy'], [$page->id]) }}">@lang('superadmin::saas.delete')</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@stop
@section('javascript')
<script type="text/javascript">
	$(document).on('click', 'a.delete_page', function(e) {
		var page_details = $(this).closest('.page_details')
		e.preventDefault();
        swal({
            title: LANG.sure,
            icon: 'warning',
            buttons: true,
            dangerMode: true,
        }).then(willDelete => {
            if (willDelete) {
                var href = $(this).attr('href');
                var data = $(this).serialize();

                $.ajax({
                    method: 'DELETE',
                    url: href,
                    dataType: 'json',
                    data: data,
                    success: function(result) {
                        if (result.success == true) {
                            page_details.remove();
                            toastr.success(result.msg);
                        } else {
                            toastr.error(result.msg);
                        }
                    },
                });
            }
        });
    });
</script>
@endsection