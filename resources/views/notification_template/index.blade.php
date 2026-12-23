@extends('layouts.app')
@section('title', __('lang_v1.notification_templates'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">{{ __('lang_v1.notification_templates')}}</h1>
</section>

<!-- Main content -->
<section class="content">
    {{-- Bangla SMS texts: fills the SMS boxes, nothing is saved until "Save" is pressed --}}
    <div class="callout callout-info" style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
        <div>
            <strong>বাংলা SMS</strong> &mdash; fill every SMS box below with Bangla text (tags like {contact_name} stay). Review, then press Save.
            <br><small>Bangla SMS use Unicode: about 70 characters per SMS part instead of 160, so they use more SMS credit.</small>
        </div>
        <button type="button" class="tw-dw-btn tw-dw-btn-primary tw-dw-btn-sm tw-text-white" id="fill_bangla_sms">SMS-এ বাংলা লেখা বসান</button>
    </div>
    {!! Form::open(['url' => action([\App\Http\Controllers\NotificationTemplateController::class, 'store']), 'method' => 'post' ]) !!}

    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => __('lang_v1.notifications') . ':'])
                @include('notification_template.partials.tabs', ['templates' => $general_notifications])
            @endcomponent
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => __('lang_v1.customer_notifications') . ':'])
                @include('notification_template.partials.tabs', ['templates' => $customer_notifications])
            @endcomponent
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => __('lang_v1.supplier_notifications') . ':'])
                @include('notification_template.partials.tabs', ['templates' => $supplier_notifications])

                <div class="callout callout-warning">
                    <p>@lang('lang_v1.logo_not_work_in_sms'):</p>
                </div>
            @endcomponent
        </div>
    </div>
    <div class="row">
        <div class="col-md-12 text-center">
            <button type="submit" class="tw-dw-btn tw-dw-btn-error tw-dw-btn-lg tw-text-white">@lang('messages.save')</button>
        </div>
    </div>
    {!! Form::close() !!}

</section>
<!-- /.content -->
@stop
@section('javascript')
<script type="text/javascript">
    $('textarea.ckeditor').each( function(){
        var editor_id = $(this).attr('id');
        tinymce.init({
            selector: 'textarea#'+editor_id,
        });
    });
</script>
<script type="text/javascript">
    // Bangla SMS texts for each notification (tags are kept exactly)
    $(document).on("click", "#fill_bangla_sms", function () {
        var bangla = {
            new_sale: "প্রিয় {contact_name}, আমাদের থেকে কেনাকাটার জন্য ধন্যবাদ। {business_name}",
            payment_received: "প্রিয় {contact_name}, আপনার {received_amount} পেমেন্ট আমরা পেয়েছি। ধন্যবাদ। {business_name}",
            payment_reminder: "প্রিয় {contact_name}, আপনার {due_amount} বাকি আছে। অনুগ্রহ করে দ্রুত পরিশোধ করুন। {business_name}",
            new_booking: "প্রিয় {contact_name}, আপনার বুকিং নিশ্চিত হয়েছে। সময়: {start_time} থেকে {end_time}, টেবিল: {table}, শাখা: {location}",
            new_quotation: "প্রিয় {contact_name}, আপনার কোটেশন তৈরি হয়েছে। ধন্যবাদ। {business_name}",
            new_order: "প্রিয় {contact_name}, রেফারেন্স নং {order_ref_number} এর একটি নতুন অর্ডার দেওয়া হয়েছে। অনুগ্রহ করে দ্রুত পণ্য প্রস্তুত করুন। {business_name}",
            payment_paid: "ইনভয়েস নং {order_ref_number} এর বিপরীতে আমরা {paid_amount} পরিশোধ করেছি। অনুগ্রহ করে নোট করে রাখুন। {business_name}",
            items_received: "ইনভয়েস রেফারেন্স নং {order_ref_number} এর সব পণ্য আমরা বুঝে পেয়েছি। ধন্যবাদ। {business_name}",
            items_pending: "ইনভয়েস রেফারেন্স নং {order_ref_number} এর কিছু পণ্য এখনো পাইনি। অনুগ্রহ করে দ্রুত পাঠান। {business_name}",
            purchase_order: "রেফারেন্স নং {order_ref_number} এর একটি নতুন ক্রয় অর্ডার দেওয়া হয়েছে। {business_name}"
        };
        var filled = 0;
        $.each(bangla, function (key, text) {
            var box = $("#" + key + "_sms_body");
            if (box.length) { box.val(text); filled++; }
        });
        toastr.success(filled + " SMS template(s) filled in Bangla. Press Save to keep them.");
    });
</script>
@endsection