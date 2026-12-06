<!DOCTYPE html>
<html lang="en">
<body style="margin:0;padding:24px;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;color:#0a1633;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;">
        <tr>
            <td style="background:#123a9c;padding:20px 24px;color:#ffffff;font-size:18px;font-weight:bold;">
                New inquiry from the website
            </td>
        </tr>
        <tr>
            <td style="padding:24px;font-size:15px;line-height:1.6;">
                @if ($branchName)
                    <p style="margin:0 0 4px;color:#5a6785;font-size:13px;">Branch</p>
                    <p style="margin:0 0 16px;font-weight:bold;">{{ $branchName }}</p>
                @endif

                <p style="margin:0 0 4px;color:#5a6785;font-size:13px;">Name</p>
                <p style="margin:0 0 16px;font-weight:bold;">{{ $inquiry->name }}</p>

                <p style="margin:0 0 4px;color:#5a6785;font-size:13px;">Mobile</p>
                <p style="margin:0 0 16px;"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $inquiry->phone) }}" style="color:#123a9c;">{{ $inquiry->phone }}</a></p>

                @if ($inquiry->email)
                    <p style="margin:0 0 4px;color:#5a6785;font-size:13px;">Email</p>
                    <p style="margin:0 0 16px;">{{ $inquiry->email }}</p>
                @endif

                <p style="margin:0 0 4px;color:#5a6785;font-size:13px;">Installation address</p>
                <p style="margin:0 0 16px;">{{ $inquiry->address }}</p>

                <p style="margin:0 0 4px;color:#5a6785;font-size:13px;">Plan</p>
                <p style="margin:0 0 16px;">{{ $planLabel }}</p>

                @if ($inquiry->message)
                    <p style="margin:0 0 4px;color:#5a6785;font-size:13px;">Message</p>
                    <p style="margin:0 0 16px;white-space:pre-line;">{{ $inquiry->message }}</p>
                @endif

                <p style="margin:24px 0 0;">
                    <a href="{{ $adminUrl }}" style="display:inline-block;background:#ffc23d;color:#0a1633;text-decoration:none;font-weight:bold;padding:12px 20px;border-radius:8px;">Open in admin</a>
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
