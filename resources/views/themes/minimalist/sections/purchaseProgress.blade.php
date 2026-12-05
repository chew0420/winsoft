@php
    $purchaseSteps = [
        1 => 'Shopping Bag',
        2 => 'Checkout',
        3 => 'Confirmation'
    ];
@endphp

<nav class="ml-purchase-progress" aria-label="Purchase progress">
    @foreach($purchaseSteps as $step => $title)
        <div class="ml-purchase-step {{ $step === $purchaseStep ? 'ml-step-current' : '' }} {{ $step < $purchaseStep ? 'ml-step-completed' : '' }}" @if($step === $purchaseStep) aria-current="step" @endif>
            <span class="ml-step-number">{{ str_pad($step, 2, '0', STR_PAD_LEFT) }}</span>
            <span class="ml-step-title">{{ $title }}</span>
        </div>

        @if(!$loop->last)
            <span class="ml-purchase-line" aria-hidden="true"></span>
        @endif
    @endforeach
</nav>