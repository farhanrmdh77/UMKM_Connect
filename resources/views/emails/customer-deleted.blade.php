<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemberitahuan Penghapusan Akun Member</title>
</head>
<body style="margin:0;padding:0;background-color:#f8fafc;font-family:'Inter',Arial,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f8fafc;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:580px;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">
                    <tr>
                        <td style="background:linear-gradient(135deg,#4f46e5,#6366f1);padding:28px 32px;color:#ffffff;">
                            <div style="font-size:12px;letter-spacing:0.08em;text-transform:uppercase;opacity:0.9;font-weight:600;">Pemberitahuan Akun Member</div>
                            <h1 style="margin:8px 0 0;font-size:21px;font-weight:700;color:#ffffff;">Akun Pelanggan Anda Telah Dihapus</h1>
                            <div style="margin-top:4px;font-size:13px;color:#e0e7ff;">{{ $storeName }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 32px;">
                            <p style="margin:0 0 16px;font-size:15px;color:#0f172a;font-weight:600;">
                                Halo {{ $customerName }},
                            </p>

                            <p style="margin:0 0 16px;font-size:14px;line-height:1.7;color:#334155;">
                                Kami menginformasikan bahwa akun keanggotaan pelanggan Anda di <strong>{{ $storeName }}</strong> telah dihapus dari sistem pada <strong>{{ $deletedAt }}</strong>.
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px;margin-bottom:20px;">
                                <tr>
                                    <td>
                                        <div style="font-size:12px;color:#64748b;font-weight:600;text-transform:uppercase;">Ringkasan Akun Sebelum Dihapus</div>
                                        <div style="margin-top:6px;font-size:14px;color:#0f172a;">
                                            Nama Member: <strong>{{ $customerName }}</strong>
                                        </div>
                                        <div style="margin-top:4px;font-size:14px;color:#0f172a;">
                                            Sisa Saldo Poin: <strong>{{ number_format($remainingPoints) }} Poin</strong>
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
                                Apabila penghapusan ini dilakukan tanpa permintaan Anda atau Anda ingin mendaftar kembali sebagai pelanggan, silakan hubungi tim {{ $storeName }} secara langsung.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f8fafc;padding:20px 32px;text-align:center;font-size:12px;color:#64748b;border-top:1px solid #e2e8f0;">
                            {{ $storeName }}@if($storeAddress) &bull; {{ $storeAddress }}@endif
                            <div style="margin-top:4px;">Dikelola dengan UMKM Connect</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

