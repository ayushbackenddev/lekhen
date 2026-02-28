<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        html, body {
            width: max-content;
            margin: 0 auto;
        }

        body {
            margin: 0;
            padding: 0;
            background: #ccc;
            font-size: 15px;
            line-height: normal;
            color: #000;
            font-family: arial, monospace;
        }
    </style>
</head>
<body >
<table align="center" cellpadding="0" cellspacing="0" width="100%">
    <tbody>
    <tr>
        <td align="center">
            <table align="center" cellpadding="0" cellspacing="0" style="background: #fff;" width="640">
                <tbody>
                <tr>
                    <td align="center" style="padding:15px 45px; background-color:#4E0DA1;" width="540"><a
                            href="javascript:;" style="display: inline-block;" target="_blank"><img
                                alt="{{config('general_settings.SITE_NAME')}} logo"
                                src="{{checkFileExist(config('general_settings.SITE_LOGO'))}}"
                                style="width: 150px;"/>
                        </a></td>
                </tr>
                @yield('content')
                <tr>
                    <td style="padding: 25px 45px 5px; font-family: arial; font-size: 14px; color: #333; line-height: normal;"
                        width="550">Thank you,
                    </td>
                </tr>
                <tr>
                    <td style="padding: 0 45px 50px; font-family: arial; font-size: 14px; font-weight: bold; color: #000; line-height: normal;"
                        width="550">The {{config('general_settings.SITE_NAME')}}Team
                    </td>
                </tr>
                </tbody>
            </table>
        </td>
    </tr>
    </tbody>
</table>
</body>
</html>
