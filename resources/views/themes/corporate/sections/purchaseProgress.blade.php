@php
    $purchaseSteps = [
        1 => ['title' => 'Shopping Cart', 'subtitle' => 'Review selected products'],
        2 => ['title' => 'Checkout', 'subtitle' => 'Confirm delivery and payment'],
        3 => ['title' => 'Confirmation', 'subtitle' => 'Order confirmation']
    ];
@endphp

<nav class="cp-purchase-progress" aria-label="Purchase progress">
    @foreach($purchaseSteps as $step => $information)
        <div class="cp-progress-step {{ $step === $purchaseStep ? 'cp-step-current' : '' }} {{ $step < $purchaseStep ? 'cp-step-completed' : '' }}" @if($step === $purchaseStep) aria-current="step" @endif>
            <div class="cp-progress-number">
                @if($step < $purchaseStep)
                    <i class="fas fa-check"></i>
                @else
                    {{ $step }}
                @endif
            </div>
            <div class="cp-progress-text">
                <strong>{{ $information['title'] }}</strong>
                <span>{{ $information['subtitle'] }}</span>
            </div>
        </div>

        @if(!$loop->last)
            <div class="cp-progress-line"></div>
        @endif
    @endforeach
</nav>