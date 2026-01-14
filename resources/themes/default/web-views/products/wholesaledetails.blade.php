@extends('layouts.front-end.app')

@section('title', $product->product->name)

@push('css_or_js')
@include(VIEW_FILE_NAMES['product_seo_meta_content_partials'], ['metaContentData' => $product?->seoInfo, 'productDetails' => $product])
<link rel="stylesheet" href="{{ theme_asset(path: 'public/assets/front-end/css/product-details.css') }}" />

@endpush

@section('content')
@include('layouts.front-end.partials._store-header')

@if(session('success'))
<div class="alert alert-success">
    {{ session('success') }}
</div>
@endif
<style>
    .form-check-input.moq-toggle {
        width: 100%;
        height: auto;
        transform: scale(1.5);
        cursor: pointer;
    }

    body {
        background-color: white;
    }
</style>

@if(session('error'))
<div class="alert alert-danger">
    {{ session('error') }}
</div>
@endif
<section>
    <div class="container py-4">
       <div class="card">
        <div class="card-body">
             <div class="row {{Session::get('direction') === "rtl" ? '__dir-rtl' : ''}}">
            <div class="col-md-4">
                <div class="cz-product-gallery">
                    <div class="cz-preview">
                        <div id="sync1" class="owl-carousel owl-theme product-thumbnail-slider">

                            @for ($i = 0; $i < 3; $i++) {{-- repeat 3 times for example --}}
                                <div class="product-preview-item d-flex align-items-center justify-content-center {{ $i == 0 ? 'active' : '' }}" id="image{{ $i }}">
                                <img class="cz-image-zoom img-responsive w-100"
                                    src="{{ getStorageImages(path: $product->product->thumbnail_full_url, type: 'product') }}"
                                    data-zoom="{{ getStorageImages(path: $product->product->thumbnail_full_url, type: 'product') }}"
                                    alt="{{ $product->product->name }}">
                                <div class="cz-image-zoom-pane"></div>
                        </div>
                        @endfor

                    </div>
                </div>
            </div>
        </div>
      
    

        <div class="col-lg-5 col-md-8 mt-md-0 mt-sm-3 web-direction">
            <div class="details __h-100 product-cart-option-container">
                <h2 class="mb-2 __inline-24">{{ $product->product->name }}</h2>
                @if($product->variation_key)
<div class="alert alert-light border-start border-primary border-4 p-3 mb-4">
    <strong>Selected Variant:</strong>
    <span class="text-primary fw-bold">
        {{ str_replace('|', ' • ', $product->variation_key) }}
    </span>
</div>
@endif
                <p class="text-muted mb-4">{{ $product->product->description }}</p>
                @if(auth()->guard('customer')->check() && auth()->guard('customer')->user()->user_type == 1)
                <form action="{{ route('web.addwholesale') }}" method="POST">
                    @csrf
                    {{-- Send actual product ID --}}
                    <input type="hidden" name="product_id" value="{{ $product->product->id }}">
                    <input type="hidden" name="seller_id" value="{{ $product->seller_id }}">
                    <input type="hidden" name="name" value="{{ $product->product->name }}">
                    <input type="hidden" name="variant" value="{{ $product->variation_type ?? null }}">
                    <input type="hidden" name="tax" value="{{ $product->product->tax }}">
                    <input type="hidden" name="tax_model" value="{{ $product->product->tax_model }}">
                    <input type="hidden" name="thumbnail" value="{{ getStorageImages(path: $product->product->thumbnail_full_url, type: 'product') }}">

                    @php
                    $range = $filteredRanges[0] ?? null;
                    @endphp

                    @if($range)
                    <input type="hidden" name="price" value="{{ $range->price_per_piece }}">
                    <input type="hidden" name="discount" value="{{ getProductPriceByType(product: $product, type: 'discount', result: 'value') }}">
                    <input type="hidden" name="shipping_cost" value="0">
                    <input type="hidden" name="price_range_id" value="{{ $range->id }}" id="selected-range-id" data-min="{{ $range->min_qty }}" data-max="{{ $range->max_qty }}">

                    <div class="d-flex align-items-center gap-3"> <label for="quantity" class="fw-semibold">Select Quantity:</label>
                        <div class="d-flex justify-content-center align-items-center quantity-box border rounded border-base web-text-primary">
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-number __p-10 web-text-primary" onclick="changeQuantity(-1)">-</button>
                            </span>
                            <input type="number" id="quantity" name="quantity" class="form-control input-number text-center product-details-cart-qty __inline-29 border-0 " required min="{{ $moqOverride ? 1 : $range->min_qty }}">
                            <span class="input-group-btn">

                                <button type="button" class="btn btn-number __p-10 web-text-primary" onclick="changeQuantity(1)">+</button>
                            </span>

                        </div>

                    </div>

                    <div class="product-description-label text-dark font-bold text-capitalize">
                        <p class="text-muted mb-3">Min-Qty: <strong id="min-val">{{ $range->min_qty }}</strong> pcs

                    </div>
                    <div class="mb-3">
                        <span class="d-flex align-items-end gap-2">
                            <span class="text-success fs-4 fw-bold">
                                {{ webCurrencyConverter($range->price_per_piece) }} / piece
                            </span>
                            <span class="text-nowrap fs-10">
                                @if ($product->product->tax_model === "exclude")
                                ({{ translate('tax')}}
                                : {{ webCurrencyConverter(amount: $product->product['tax'])}}
                                )
                                @else
                                ({{ translate('tax_included')}})
                                @endif
                            </span>
                            @if(getProductPriceByType(product: $product, type: 'discount', result: 'value') > 0)
                            <del class="text-muted fs-5 fw-semibold">
                                {{ webCurrencyConverter($product->unit_price) }}
                            </del>
                            @endif
                        </span>
                    </div>
                  <div class="d-flex gap-2 align-item-center flex-wrap">
                      <a href="{{ route('store') }}" class="btn btn-primary">Back</a>
                    <button type="submit" class="btn btn-success" id="submit-btn">Add to Purchase Order</button>
                  </div>
                    @else
                    <p class="text-danger">No price range available.</p>
                    @endif
                </form>
                @else
                <p class="text-danger">You need to be a wholesaler to add to cart.</p>
                @endif
            </div>

        </div>
    </div>

</section>
@endsection
@push('css_or_js')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const quantityInput = document.getElementById('quantity');
        const submitBtn = document.getElementById('submit-btn');
        const selectedRange = document.getElementById('selected-range-id');

        @if(!$moqOverride)
        const minQty = parseInt(selectedRange.dataset.min);
        const maxQty = parseInt(selectedRange.dataset.max);
        const minDisplay = document.getElementById('min-val');
        const maxDisplay = document.getElementById('max-val');

        quantityInput.value = minQty;

        window.changeQuantity = function(amount) {
            let currentQty = parseInt(quantityInput.value) || 0;
            let newQty = currentQty + amount;

            if (newQty < minQty) {
                alert(`Minimum quantity allowed is ${minQty}.`);
                quantityInput.value = minQty;
            } else {
                quantityInput.value = newQty;
            }

            checkQuantity();
        };

        quantityInput.addEventListener('blur', checkQuantity); // only on input blur
        quantityInput.addEventListener('input', validateSilently); // just disables/enables

        function validateSilently() {
            const qty = parseInt(quantityInput.value);
            submitBtn.disabled = isNaN(qty) || qty < minQty;
        }

        function checkQuantity() {
            const qty = parseInt(quantityInput.value);
            if (isNaN(qty) || qty < minQty) {
                alert(`Minimum quantity allowed is ${minQty}.`);
                quantityInput.value = minQty;
                submitBtn.disabled = true;
            } else {
                submitBtn.disabled = false;
            }
        }

        @else
        // ✅ MOQ override: allow any quantity >= 1
        window.changeQuantity = function(amount) {
            let currentQty = parseInt(quantityInput.value) || 0;
            let newQty = currentQty + amount;
            if (newQty > 0) quantityInput.value = newQty;
        };

        quantityInput.addEventListener('input', function() {
            const qty = parseInt(quantityInput.value);
            submitBtn.disabled = isNaN(qty) || qty < 1;
        });

        quantityInput.value = 1;
        submitBtn.disabled = false;
        @endif
    });
</script>


@endpush