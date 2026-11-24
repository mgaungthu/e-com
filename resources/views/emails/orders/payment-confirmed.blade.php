@extends('emails.orders.layout')

@section('title', 'Payment Confirmed')

@section('content')
                {{-- Content --}}
                <tr>
                    <td
                        style="
                            padding: 36px 32px 32px;
                        "
                    >
                        {{-- Success badge --}}
                        <table
                            role="presentation"
                            width="100%"
                            cellspacing="0"
                            cellpadding="0"
                            border="0"
                        >
                            <tr>
                                <td align="center">
                                    <div
                                        style="
                                            display: inline-block;
                                            width: 56px;
                                            height: 56px;
                                            line-height: 56px;
                                            text-align: center;
                                            background-color: #EAF6F1;
                                            border-radius: 50%;
                                            color: #16845B;
                                            font-size: 28px;
                                            font-weight: 700;
                                        "
                                    >
                                        ✓
                                    </div>
                                </td>
                            </tr>
                        </table>

                        <h1
                            style="
                                margin: 22px 0 0;
                                text-align: center;
                                color: #21191A;
                                font-size: 25px;
                                line-height: 1.3;
                                font-weight: 700;
                            "
                        >
                            Payment Confirmed
                        </h1>

                        <p
                            style="
                                margin: 18px 0 0;
                                text-align: center;
                                color: #8B8B95;
                                font-size: 15px;
                                line-height: 1.7;
                            "
                        >
                            Thank you,
                            {{ $order->customer?->name ?? 'Customer' }}.
                        </p>

                        <p
                            style="
                                margin: 10px 0 0;
                                text-align: center;
                                color: #8B8B95;
                                font-size: 15px;
                                line-height: 1.7;
                            "
                        >
                            We have confirmed your payment for order
                            <strong style="color: #21191A;">
                                {{ $order->order_number }}
                            </strong>.
                        </p>

                        {{-- Payment Summary --}}
                        <table
                            role="presentation"
                            width="100%"
                            cellspacing="0"
                            cellpadding="0"
                            border="0"
                            style="
                                width: 100%;
                                margin-top: 30px;
                                background-color: #F5F5F4;
                                border: 1px solid #E8E5E1;
                                border-radius: 14px;
                            "
                        >
                            <tr>
                                <td
                                    style="
                                        padding: 18px;
                                    "
                                >
                                    <div
                                        style="
                                            color: #8B8B95;
                                            font-size: 11px;
                                            line-height: 16px;
                                            font-weight: 700;
                                            letter-spacing: 0.7px;
                                            text-transform: uppercase;
                                        "
                                    >
                                        Order Number
                                    </div>

                                    <div
                                        style="
                                            margin-top: 5px;
                                            color: #21191A;
                                            font-size: 15px;
                                            line-height: 22px;
                                            font-weight: 700;
                                        "
                                    >
                                        {{ $order->order_number }}
                                    </div>
                                </td>
                            </tr>

                            <tr>
                                <td
                                    style="
                                        padding: 0 18px;
                                    "
                                >
                                    <div
                                        style="
                                            height: 1px;
                                            background-color: #E8E5E1;
                                        "
                                    ></div>
                                </td>
                            </tr>

                            <tr>
                                <td
                                    style="
                                        padding: 18px;
                                    "
                                >
                                    <div
                                        style="
                                            color: #8B8B95;
                                            font-size: 11px;
                                            line-height: 16px;
                                            font-weight: 700;
                                            letter-spacing: 0.7px;
                                            text-transform: uppercase;
                                        "
                                    >
                                        Amount Paid
                                    </div>

                                    <div
                                        style="
                                            margin-top: 5px;
                                            color: #16845B;
                                            font-size: 22px;
                                            line-height: 28px;
                                            font-weight: 700;
                                        "
                                    >
                                        {{ number_format((float) $order->grand_total) }}
                                        MMK
                                    </div>
                                </td>
                            </tr>
                        </table>

                        {{-- Status --}}
                        <table
                            role="presentation"
                            width="100%"
                            cellspacing="0"
                            cellpadding="0"
                            border="0"
                            style="
                                width: 100%;
                                margin-top: 24px;
                                background-color: #F1FAF6;
                                border-left: 3px solid #16845B;
                                border-radius: 10px;
                            "
                        >
                            <tr>
                                <td
                                    style="
                                        padding: 15px 16px;
                                        color: #21191A;
                                        font-size: 13px;
                                        line-height: 21px;
                                    "
                                >
                                    Your payment has been successfully confirmed.
                                    Your order is now being prepared.
                                </td>
                            </tr>
                        </table>

                        <p
                            style="
                                margin: 22px 0 0;
                                color: #8B8B95;
                                font-size: 12px;
                                line-height: 1.7;
                                text-align: center;
                            "
                        >
                            We will keep you updated as your order moves
                            through the next steps.
                        </p>
                    </td>
                </tr>
@endsection
