<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Proximus EK-Selfie Refill Reset</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f7fb;font-family:'Segoe UI',Arial,Helvetica,sans-serif;color:#2b3f57;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f4f7fb;padding:40px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:640px;background-color:#ffffff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.06);overflow:hidden;">
                    <tr>
                        <td align="center" style="background-color:#000;padding:24px 20px;">
                            <h1 style="margin:0;font-size:26px;line-height:32px;font-weight:700;color:#ffffff;">Proximus EK-Selfie App</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px 36px;">
                            <p style="margin:0 0 18px 0;font-size:20px;line-height:28px;font-weight:600;color:#1f2f44;">Hello Team,</p>
                            <p style="margin:0 0 12px 0;font-size:16px;line-height:24px;color:#526579;">
                                Printer "{{ $printer_name }}" at booth "{{ $booth_name }}" has been refilled successfully.
                            </p>
                            <p style="margin:28px 0 0 0;font-size:15px;line-height:24px;color:#526579;">
                                Thank you,<br>
                                <strong>Proximus EK-Selfie App</strong>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="background-color:#f1f4f8;padding:16px 20px;font-size:13px;line-height:20px;color:#7a8a9e;">
                            &copy; {{ date('Y') }} Proximus EK-Selfie. All rights reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
