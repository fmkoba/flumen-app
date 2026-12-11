<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Confirme seu e-mail no Flumen</title>
</head>
<body style="margin:0;background-color:#edf4fc;color:#142b43;font-family:Arial,Helvetica,sans-serif;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;">
        Confirme seu endereço de e-mail para ativar sua conta de gestão contratual.
    </div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#edf4fc;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <!--[if mso]><table role="presentation" width="560" cellpadding="0" cellspacing="0"><tr><td><![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;border:1px solid #d6e4f2;border-radius:16px;background-color:#ffffff;">
                    <tr>
                        <td style="padding:24px 28px;border-top:4px solid #1b5b9a;border-bottom:1px solid #d6e4f2;border-radius:16px 16px 0 0;">
                            <img src="{{ asset('flumen-logo.png') }}" width="190" height="54" alt="Flumen Hydrotech Engenharia"
                                 style="display:block;width:190px;max-width:100%;height:auto;border:0;color:#102d52;font-size:14px;">
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <h1 style="margin:0 0 18px;color:#102d52;font-size:28px;line-height:1.2;letter-spacing:-0.5px;">
                                Confirme seu e-mail
                            </h1>
                            <p style="margin:0 0 12px;font-size:16px;line-height:1.6;overflow-wrap:anywhere;">Olá, {{ $name }}!</p>
                            <p style="margin:0 0 22px;color:#49627a;font-size:16px;line-height:1.6;">
                                Confirme seu endereço de e-mail para ativar sua conta no Flumen e acessar a área de gestão contratual.
                            </p>
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td bgcolor="#1b5b9a" style="border-radius:8px;mso-padding-alt:13px 20px;">
                                        <a href="{{ $actionUrl }}" style="display:inline-block;border:1px solid #1b5b9a;border-radius:8px;padding:12px 19px;color:#ffffff;font-size:16px;font-weight:bold;line-height:1.4;text-decoration:none;mso-padding-alt:0;">{{ $actionText }}</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:14px 0 0;color:#49627a;font-size:14px;line-height:1.6;">
                                O link expira em {{ $expiresInMinutes }} minutos.
                            </p>
                            <p style="margin:24px 0 0;color:#49627a;font-size:14px;line-height:1.6;">
                                Se você não criou uma conta no Flumen, pode ignorar este e-mail.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 28px;border-top:1px solid #d6e4f2;background-color:#e3effc;border-radius:0 0 16px 16px;color:#49627a;font-size:13px;line-height:1.6;">
                            Se o botão não abrir, copie e cole este endereço no navegador:<br>
                            <a href="{{ $actionUrl }}" style="color:#1b5b9a;overflow-wrap:anywhere;word-break:break-all;">{{ $actionUrl }}</a>
                        </td>
                    </tr>
                </table>
                <!--[if mso]></td></tr></table><![endif]-->
            </td>
        </tr>
    </table>
</body>
</html>
