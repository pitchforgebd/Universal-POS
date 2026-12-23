@extends('layouts.app')
@section('title', __('superadmin::saas.packages'))
@section('content')
<div class="sc-page">
    <header class="sc-head">
        <div><h1>@lang('superadmin::saas.packages')</h1><p>@lang('superadmin::saas.packages_sub')</p></div>
        <div class="sc-actions"><a class="sc-btn sc-btn--primary" href="{{ url('superadmin/packages/create') }}">@include('superadmin::layouts.partials.icon', ['name' => 'plus']) @lang('superadmin::saas.add_package')</a></div>
    </header>
    @if ($packages->isEmpty())
        <section class="sc-panel"><p class="sc-empty">@lang('superadmin::saas.no_packages_yet')</p></section>
    @endif
    <div class="sc-plans">
        @foreach ($packages as $package)
            @include('superadmin::packages.card', ['mode' => 'admin'])
        @endforeach
    </div>
    {{ $packages->links() }}
</div>
@endsection
