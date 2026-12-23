{{-- SSLCommerz checkout: the price is worked out again on the server from the package and coupon. --}}
<div class="col-md-12">
    <form action="{{ action([\Modules\Superadmin\Http\Controllers\SslCommerzController::class, 'initiate'], [$package->id]) }}" method="POST">
        {{ csrf_field() }}
        <input type="hidden" name="coupon_code" value="{{ request()->get('code') ?? null }}">

        <button type="submit" class="tw-dw-btn tw-dw-btn-primary tw-text-white tw-dw-btn-sm">
            <i class="fas fa-mobile-alt"></i> {{ $v }}
        </button>
    </form>
    <p class="help-block">Pay with bKash, Nagad, Rocket, Visa, Mastercard or internet banking on the secure SSLCommerz page. The subscription starts as soon as the payment is confirmed.</p>
</div>
