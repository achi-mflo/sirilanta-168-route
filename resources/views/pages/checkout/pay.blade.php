@extends('layouts.payment')


@section('content')
<div class="row min-h-50vh">

    <div class="col-12 text-center">
        @if(!empty($_p))
        <iframe name="output_frame" id="output_frame" src="{{ $_p }}" width="800" height="600"></iframe>
        @endif
    </div>
</div>
@stop

@section('script')
<style>
    @media (max-width: 540px) {
        iframe {
            aspect-ratio: 16 / 9;
            height: 70vh;
            width: 100%;
        }
    }

</style>
<script>
    const handlePaymentPostMessages = ({
        data
    }) => {
        const {
            paymentResult
        } = data
        if (paymentResult) {
            const {
                respCode
                , respDesc
                , respData
            } = paymentResult
            const home = document.querySelector('#back-to-home')

            if (respCode == '2000') {
                home.classList.remove('d-none')
                // alert("payment completed")
                // window.location.replace("./payment/thankyou")
            }
        }
    }

    window.addEventListener('message', handlePaymentPostMessages)

    document.querySelector('#submit-booking-record').addEventListener('click', () => {
        document.querySelector('#booking-record').submit()
    })

</script>
@stop
