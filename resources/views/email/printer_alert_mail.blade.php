<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Proximus EK-Selfie Alert</title>
</head>

<body
    style="margin:0;padding:0;background-color:#f4f7fb;font-family:'Segoe UI',Arial,Helvetica,sans-serif;color:#2b3f57;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
        style="background-color:#f4f7fb;padding:40px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                    style="max-width:640px;background-color:#ffffff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.06);overflow:hidden;">
                    <!-- Header -->
                    <tr>
                        <td align="center" style="background-color:#000;padding:24px 20px;">
                            <h1 style="margin:0;font-size:26px;line-height:32px;font-weight:700;color:#ffffff;">Proximus
                                EK-Selfie App</h1>
                        </td>
                    </tr>
                    <!-- Body -->
                    <tr>
                        <td style="padding:32px 36px;">
                            <p style="margin:0 0 18px 0;font-size:20px;line-height:28px;font-weight:600;color:#1f2f44;">
                                Hello Team,</p>
                            <p style="margin:0 0 12px 0;font-size:16px;line-height:24px;color:#526579;">
                                We noticed one of your printers is running low on pages. Please take a moment to check
                                the details below.
                            </p>

                            <table width="100%" cellpadding="0" cellspacing="0"
                                style="margin:20px 0;border-collapse:collapse;">
                                 <tr>
                                    <td
                                        style="padding:10px 0;font-size:16px;color:#1f2f44;font-weight:600;width:180px;">
                                        Booth Name:</td>
                                    <td style="padding:10px 0;font-size:16px;color:#526579;">{{ $booth_name ?? '-' }}
                                    </td>
                                </tr>
                                <tr style="border-top:1px solid #eef2f6;">
                                    <td
                                        style="padding:10px 0;font-size:16px;color:#1f2f44;font-weight:600;width:180px;">
                                        Printer Name:</td>
                                    <td style="padding:10px 0;font-size:16px;color:#526579;">{{ $printer_name ?? '-' }}
                                    </td>
                                </tr>
                                <tr style="border-top:1px solid #eef2f6;">
                                    <td style="padding:10px 0;font-size:16px;color:#1f2f44;font-weight:600;">Remaining
                                        Capacity:</td>
                                    <td style="padding:10px 0;font-size:16px;color:#526579;">
                                        {{ $remaining_capacity ?? '-' }}</td>
                                </tr>
                                <tr style="border-top:1px solid #eef2f6;">
                                    <td style="padding:10px 0;font-size:16px;color:#1f2f44;font-weight:600;">Available
                                        Pages:</td>
                                    <td style="padding:10px 0;font-size:16px;color:#526579;">
                                        {{ $available_pages ?? '-' }}</td>
                                </tr>
                            </table>

                            <p style="margin:20px 0;font-size:16px;line-height:24px;color:#526579;">
                                Please <strong>re-fill the printer pages</strong> soon to ensure continuous operation.
                            </p>

                            <p style="margin:28px 0 0 0;font-size:15px;line-height:24px;color:#526579;">
                                Thank you,<br>
                                <strong>Proximus EK-Selfie App</strong>
                            </p>
                        </td>
                    </tr>
                    <!-- Footer -->
                    <tr>
                        <td align="center"
                            style="background-color:#f1f4f8;padding:16px 20px;font-size:13px;line-height:20px;color:#7a8a9e;">
                            &copy; {{ date('Y') }} Proximus EK-Selfie. All rights reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
