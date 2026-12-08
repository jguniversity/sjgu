
@extends('layouts.authentication.master')

@section('title', $protection->title ?? 'PIN Akses')

@section('script')
<style>
    .pin-display {
        font-size: 28px;
        letter-spacing: 12px;
        text-align: center;
        font-weight: bold;
        height: 55px;
        background: #f5f5f9;
        border: 1px solid #d9dee3;
        border-radius: 10px;
    }

    .pin-keypad {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
        max-width: 280px;
        margin: 20px auto;
    }

    .pin-key {
        height: 58px;
        border: 1px solid #d9dee3;
        border-radius: 12px;
        background: #f5f5f9;
        color: #566a7f;
        font-size: 22px;
        font-weight: 600;
        transition: all .15s ease;
    }

    .pin-key:hover {
        background: #696cff;
        color: #fff;
        border-color: #696cff;
    }

    .pin-key:active {
        transform: scale(.95);
    }

    .pin-key-action {
        font-size: 16px;
        background: #e7e7ff;
        color: #696cff;
    }

    .pin-submit:disabled {
        opacity: .5;
        cursor: not-allowed;
    }
</style>

<script>
    const getRandomNumber = (limit) => Math.floor(Math.random() * limit);

    const getRandomColor = () => {
        const h = getRandomNumber(360);
        return `hsl(${h}deg, 100%, 90%)`;
    };

    const setBackgroundColor = () => {
        const randomColor = getRandomColor();
        const randomColor2 = getRandomColor();

        document.body.style.backgroundImage =
            "linear-gradient(to bottom right, " + randomColor + ", " + randomColor2 + ")";
    };

    setBackgroundColor();
    setInterval(setBackgroundColor, 1500);

    document.addEventListener('DOMContentLoaded', function () {
        const pinInput = document.getElementById('pinInput');
        const submitButton = document.getElementById('pinSubmit');
        const pinForm = document.getElementById('pinForm');

        function updatePin() {
            const pin = pinInput.dataset.pin;

            pinInput.value = '●'.repeat(pin.length);
            document.getElementById('pinValue').value = pin;

            submitButton.disabled = pin.length !== 6;
        }
        pinInput.dataset.pin = '';

        document.querySelectorAll('[data-number]').forEach(button => {
            button.addEventListener('click', function () {
                let pin = pinInput.dataset.pin;

                if (pin.length < 6) {
                    pinInput.dataset.pin = pin + this.dataset.number;
                    updatePin();
                }
            });
        });

        document.getElementById('pinDelete').addEventListener('click', function () {
            pinInput.dataset.pin = pinInput.dataset.pin.slice(0, -1);
            updatePin();
        });

        document.getElementById('pinClear').addEventListener('click', function () {
            pinInput.dataset.pin = '';
            updatePin();
        });

        pinForm.addEventListener('submit', function (event) {
            if (pinInput.dataset.pin.length !== 6) {
                event.preventDefault();
                return;
            }

            pinInput.value = pinInput.dataset.pin;
        });
    });
</script>
@endsection

@section('content')
<div class="container-xxl">
    <div class="authentication-wrapper authentication-basic container-p-y">
        <div class="authentication-inner">
            <div class="card">
                <div class="card-body text-center">

                    <div class="mb-3">
                        <i class="bx bx-key bx-lg text-primary"></i>
                    </div>

                    <h4 class="mb-2">
                        {{ $protection->title ?? 'PIN Akses' }}
                    </h4>

                    <p class="text-muted mb-4">
                        {{ $protection->description ?? 'Masukkan PIN untuk melanjutkan.' }}
                    </p>

                    @if ($errors->any())
                        <div class="alert alert-danger text-start">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST"
                          action="{{ route('url.pin.confirm', $data->shortlink) }}"
                          id="pinForm">
                        @csrf

                        <div class="mb-2">
                            <input type="text"
                                   id="pinInput"
                                   class="form-control pin-display"
                                   placeholder="______"
                                   readonly
                                   autocomplete="off"
                                   aria-label="PIN">
                            <input type="hidden" name="pin" id="pinValue">
                        </div>

                        <div class="pin-keypad">
                            <button type="button" class="pin-key" data-number="1">1</button>
                            <button type="button" class="pin-key" data-number="2">2</button>
                            <button type="button" class="pin-key" data-number="3">3</button>

                            <button type="button" class="pin-key" data-number="4">4</button>
                            <button type="button" class="pin-key" data-number="5">5</button>
                            <button type="button" class="pin-key" data-number="6">6</button>

                            <button type="button" class="pin-key" data-number="7">7</button>
                            <button type="button" class="pin-key" data-number="8">8</button>
                            <button type="button" class="pin-key" data-number="9">9</button>

                            <button type="button" class="pin-key pin-key-action" id="pinClear">C</button>
                            <button type="button" class="pin-key" data-number="0">0</button>
                            <button type="button" class="pin-key pin-key-action" id="pinDelete">
                                ⌫
                            </button>
                        </div>

                        <button type="submit"
                                class="btn btn-primary w-100 pin-submit"
                                id="pinSubmit"
                                disabled>
                            <i class="bx bx-lock-open me-1"></i>
                            Lanjutkan
                        </button>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
