<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ \App\Http\Middleware\SetLocale::direction() }}">
<body style="margin:0;background:#F4EFE6;color:#292722;font-family:'Segoe UI',Tahoma,Arial,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
<tr><td align="center" style="padding:32px 16px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;">
        <tr><td dir="ltr" style="background:#183B35;color:#F4EFE6;padding:24px;font-family:Georgia,serif;letter-spacing:4px;">BODA STORE</td></tr>
        <tr><td style="padding:24px;font-size:15px;line-height:1.8;">
            <p>{{ __('account.mail.greeting', ['name' => $name]) }}</p>
            <p>{{ __('account.mail.reset_intro') }}</p>
            <p style="margin:28px 0;">
                <a href="{{ $url }}" style="display:inline-block;background:#9A5C3B;color:#ffffff;padding:14px 28px;text-decoration:none;">{{ __('account.mail.reset_button') }}</a>
            </p>
            <p>{{ __('account.mail.reset_expiry', ['minutes' => $minutes]) }}</p>
            <p style="color:#6b675f;">{{ __('account.mail.reset_ignore') }}</p>
            <p dir="ltr" style="font-size:12px;word-break:break-all;text-align:left;"><a href="{{ $url }}" style="color:#9A5C3B;">{{ $url }}</a></p>
        </td></tr>
    </table>
</td></tr>
</table>
</body>
</html>
