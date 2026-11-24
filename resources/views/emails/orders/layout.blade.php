<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        @yield('title')
    </title>
</head>

<body
    style="
        margin: 0;
        padding: 0;
        background-color: #FFFCF7;
        font-family: Arial, Helvetica, sans-serif;
        color: #21191A;
    "
>
<table
    role="presentation"
    width="100%"
    cellspacing="0"
    cellpadding="0"
    border="0"
    style="
        width: 100%;
        background-color: #FFFCF7;
        padding: 32px 16px;
    "
>
    <tr>
        <td align="center">
            <table
                role="presentation"
                width="100%"
                cellspacing="0"
                cellpadding="0"
                border="0"
                style="
                    width: 100%;
                    max-width: 520px;
                    background-color: #FFFFFF;
                    border: 1px solid #E8E5E1;
                    border-radius: 20px;
                    overflow: hidden;
                "
            >
                {{-- Header --}}
                <tr>
                    <td
                        align="center"
                        style="
                            background-color: #8A1B28;
                            padding: 28px 24px 26px;
                        "
                    >
                        <img
                            src="https://www.burmeseshaveclub.com/assets/logo-white.png"
                            alt="Burmese Shave Club"
                            width="170"
                            style="
                                display: block;
                                width: 150px;
                                max-width: 150px;
                                height: auto;
                                margin: 0 auto;
                                border: 0;
                            "
                        >
                    </td>
                </tr>

                @yield('content')

                {{-- Footer --}}
                <tr>
                    <td
                        align="center"
                        style="
                            background-color: #FFFCF7;
                            border-top: 1px solid #E8E5E1;
                            padding: 22px 24px;
                        "
                    >
                        <div
                            style="
                                color: #21191A;
                                font-size: 12px;
                                line-height: 18px;
                                font-weight: 600;
                            "
                        >
                            Burmese Shave Club
                        </div>

                        <div
                            style="
                                margin-top: 5px;
                                color: #8B8B95;
                                font-size: 11px;
                                line-height: 17px;
                            "
                        >
                            Thank you for shopping with us.
                        </div>

                        <div
                            style="
                                margin-top: 8px;
                                color: #8B8B95;
                                font-size: 10px;
                                line-height: 16px;
                            "
                        >
                            © {{ date('Y') }} Burmese Shave Club.
                            All rights reserved.
                        </div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
</html>
