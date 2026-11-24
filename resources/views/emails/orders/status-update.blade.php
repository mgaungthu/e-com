@extends('emails.orders.layout')

@section('title')
    {{ $heading }}
@endsection

@section('content')
    <tr>
        <td style="padding: 36px 32px 32px; text-align: center;">
            <h1 style="margin: 0; color: #21191A; font-size: 25px; line-height: 1.3;">
                {{ $heading }}
            </h1>

            <p style="margin: 18px 0 0; color: #5E5E68; font-size: 15px; line-height: 1.7;">
                {{ $statusMessage }}
            </p>
        </td>
    </tr>
@endsection
