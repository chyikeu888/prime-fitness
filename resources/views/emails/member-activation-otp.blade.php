<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kode OTP Aktivasi Akun — Prime Fitness Studio</title>
</head>
<body style="margin:0;padding:24px;background:#0b0f14;color:#eef6fa;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;margin:0 auto;background:#141a23;border:1px solid rgba(41,194,236,0.35);border-radius:10px;overflow:hidden;">
        <tr>
            <td style="padding:24px 28px;border-bottom:1px solid rgba(159,178,189,0.16);">
                <div style="color:#29c2ec;font-size:11px;font-weight:bold;letter-spacing:2px;text-transform:uppercase;">Prime Fitness Studio</div>
                <h1 style="margin:6px 0 0;font-size:22px;color:#ffffff;">Aktivasi Akun Member</h1>
            </td>
        </tr>
        <tr>
            <td style="padding:24px 28px;font-size:14px;line-height:1.6;color:#cbd5e1;">
                <p style="margin:0 0 12px;">Halo <strong style="color:#ffffff;">{{ $member->full_name }}</strong> (No. Member: <strong style="color:#29c2ec;">{{ $member->member_code }}</strong>),</p>
                <p style="margin:0 0 18px;">Gunakan kode OTP berikut untuk mengaktifkan akun member Prime Fitness Studio Anda:</p>
                <div style="margin:0 0 18px;padding:16px;text-align:center;background:#0f131a;border:1px solid rgba(41,194,236,0.45);border-radius:8px;">
                    <span style="font-family:monospace;font-size:32px;font-weight:bold;letter-spacing:8px;color:#29c2ec;">{{ $otp }}</span>
                </div>
                <p style="margin:0 0 8px;font-size:12px;color:#9fb2bd;">Kode OTP ini berlaku selama <strong>{{ $expiresInMinutes }} menit</strong> dan tidak boleh dibagikan kepada siapa pun.</p>
                <p style="margin:0;font-size:12px;color:#9fb2bd;">Jika Anda tidak merasa melakukan permintaan ini, abaikan email ini.</p>
            </td>
        </tr>
    </table>
</body>
</html>
