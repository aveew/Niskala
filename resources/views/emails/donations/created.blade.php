<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Donasi</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1f2937; line-height: 1.6; margin: 0; padding: 24px; background-color: #f9fafb;">
    <div style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px;">
        <h1 style="margin-top: 0; font-size: 20px; color: #111827;">Terima Kasih atas Niat Baik Anda</h1>

        <p>Halo {{ $donation->donor_email }},</p>

        <p>Donasi Anda telah kami terima dan saat ini menunggu proses pembayaran. Berikut rincian donasi Anda:</p>

        <table style="width: 100%; border-collapse: collapse; margin: 16px 0;">
            <tr>
                <td style="padding: 8px 0; color: #6b7280;">Nomor Bukti Donasi</td>
                <td style="padding: 8px 0; text-align: right; font-weight: bold;">{{ $donation->receipt_token }}</td>
            </tr>
            @if ($campaign)
                <tr>
                    <td style="padding: 8px 0; color: #6b7280;">Campaign</td>
                    <td style="padding: 8px 0; text-align: right; font-weight: bold;">{{ $campaign->title }}</td>
                </tr>
            @endif
            <tr>
                <td style="padding: 8px 0; color: #6b7280;">Nominal Donasi</td>
                <td style="padding: 8px 0; text-align: right; font-weight: bold;">Rp {{ number_format((float) $donation->amount, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td style="padding: 8px 0; color: #6b7280;">Status Pembayaran</td>
                <td style="padding: 8px 0; text-align: right; font-weight: bold;">{{ strtoupper($donation->status_pembayaran) }}</td>
            </tr>
        </table>

        <p>Silakan selesaikan pembayaran Anda agar donasi segera disalurkan kepada yang membutuhkan.</p>

        <p style="margin-bottom: 0; color: #6b7280; font-size: 13px;">
            Salam hangat,<br>
            Tim {{ config('app.name') }}
        </p>
    </div>
</body>
</html>
