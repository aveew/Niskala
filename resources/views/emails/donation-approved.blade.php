<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Donasi Lunas Niskala</title>
</head>
<body style="font-family: 'Plus Jakarta Sans', Arial, Helvetica, sans-serif; color: #1E293B; line-height: 1.65; margin: 0; padding: 24px; background-color: #F2EDE4;">
    <div style="max-width: 600px; margin: 0 auto; background-color: #FAF7F2; border: 1px solid #DCD5C9; border-radius: 12px; overflow: hidden;">
        {{-- Header Band --}}
        <div style="background-color: #14453D; padding: 24px 28px; color: #FAF7F2;">
            <p style="margin: 0 0 6px 0; font-size: 12px; font-weight: 700; letter-spacing: 0.04em; color: #E5ECE8; text-transform: uppercase;">
                {{ config('app.name', 'Niskala') }}
            </p>
            <h1 style="margin: 0; font-size: 22px; font-weight: 800; line-height: 1.3; color: #FAF7F2;">
                Terima Kasih, Donasi Anda Telah Terverifikasi
            </h1>
        </div>

        {{-- Body Content --}}
        <div style="padding: 28px;">
            <p style="margin-top: 0; font-size: 15px; color: #1E293B;">
                Halo <strong>{{ $donation->donor_email }}</strong>,
            </p>

            <p style="font-size: 14px; color: #475569;">
                Terima kasih sebesar-besarnya atas kepedulian dan dukungan Anda. Pembayaran donasi Anda telah resmi kami verifikasi sebagai <strong>lunas (PAID)</strong> dan telah ditambahkan ke dana terkumpul campaign yang Anda dukung.
            </p>

            {{-- Transaction Details Box --}}
            <div style="margin: 22px 0; background-color: #E5ECE8; border: 1px solid #DCD5C9; border-radius: 10px; padding: 18px 20px;">
                <p style="margin: 0 0 12px 0; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #14453D;">
                    Rincian Transaksi Terverifikasi
                </p>

                <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                    <tr>
                        <td style="padding: 8px 0; color: #475569; border-bottom: 1px solid #DCD5C9;">Nomor Bukti Donasi</td>
                        <td style="padding: 8px 0; text-align: right; font-weight: 700; color: #1E293B; border-bottom: 1px solid #DCD5C9;">
                            {{ $donation->receipt_token }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; color: #475569; border-bottom: 1px solid #DCD5C9;">Campaign yang Didukung</td>
                        <td style="padding: 8px 0; text-align: right; font-weight: 700; color: #1E293B; border-bottom: 1px solid #DCD5C9;">
                            {{ $campaign?->title ?? 'Campaign #' . $donation->campaign_id }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; color: #475569; border-bottom: 1px solid #DCD5C9;">Nominal Donasi</td>
                        <td style="padding: 8px 0; text-align: right; font-weight: 800; font-size: 16px; color: #14453D; border-bottom: 1px solid #DCD5C9;">
                            Rp {{ number_format((float) $donation->amount, 0, ',', '.') }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; color: #475569; border-bottom: 1px solid #DCD5C9;">Status Pembayaran</td>
                        <td style="padding: 8px 0; text-align: right; border-bottom: 1px solid #DCD5C9;">
                            <span style="display: inline-block; background-color: #DCE7E2; color: #14453D; font-weight: 700; font-size: 12px; padding: 3px 10px; border-radius: 6px;">
                                PAID (LUNAS)
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; color: #475569;">Waktu Verifikasi</td>
                        <td style="padding: 8px 0; text-align: right; font-weight: 600; color: #1E293B;">
                            {{ $verifiedAtWib }}
                        </td>
                    </tr>
                </table>
            </div>

            {{-- Unique Digital Receipt CTA --}}
            <div style="margin: 24px 0; text-align: center;">
                <a
                    href="{{ $receiptUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    style="display: inline-block; background-color: #D95D24; color: #140E0A; font-size: 14px; font-weight: 700; text-decoration: none; padding: 12px 24px; border-radius: 8px;"
                >
                    Lihat Kuitansi Digital Resmi
                </a>
                <p style="margin: 12px 0 0 0; font-size: 12px; color: #475569; word-break: break-all;">
                    Atau buka tautan berikut di browser Anda:<br>
                    <a href="{{ $receiptUrl }}" style="color: #14453D; font-weight: 600;">{{ $receiptUrl }}</a>
                </p>
            </div>

            <p style="font-size: 14px; color: #475569;">
                Bantuan Anda sangat berarti bagi saudara-saudara kita yang terdampak bencana. Anda dapat memantau perkembangan penggalangan dana secara terbuka kapan saja melalui halaman campaign Niskala.
            </p>

            <p style="margin: 24px 0 0 0; padding-top: 16px; border-top: 1px solid #DCD5C9; font-size: 13px; color: #475569;">
                Salam hangat,<br>
                <strong style="color: #1E293B;">Tim {{ config('app.name', 'Niskala') }}</strong>
            </p>
        </div>
    </div>
</body>
</html>
