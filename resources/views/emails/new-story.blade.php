<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>{{ $article->title }}</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f4f6; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color:#18181b;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f4f6; padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px; width:100%; background-color:#ffffff; border:1px solid #e4e4e7;">
          <tr>
            <td style="background-color:#111113; padding:24px 32px; text-align:center;">
              <div style="font-family:Georgia, serif; font-size:22px; letter-spacing:4px; font-weight:700; color:#ffffff;">
                CITYICONS
              </div>
              <div style="font-size:11px; letter-spacing:2px; text-transform:uppercase; color:#b51622; font-weight:700; margin-top:6px;">
                {{ $article->city ? $article->city->name . ' Edition' : 'All-India Editorial Dispatch' }}
              </div>
            </td>
          </tr>
          @if($article->cover_image)
            <tr>
              <td>
                <img src="{{ $article->cover_image }}" alt="{{ $article->title }}" style="width:100%; max-height:320px; object-fit:cover; display:block;">
              </td>
            </tr>
          @endif
          <tr>
            <td style="padding:32px;">
              @if($article->category)
                <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:1.4px; color:#b51622; margin-bottom:10px;">
                  {{ $article->category->name }}
                </div>
              @endif
              <h1 style="margin:0 0 14px; font-family:Georgia, serif; font-size:26px; line-height:1.25; color:#111113;">
                {{ $article->title }}
              </h1>
              @if($article->excerpt)
                <p style="margin:0 0 24px; font-size:15px; line-height:1.65; color:#52525b;">
                  {{ $article->excerpt }}
                </p>
              @endif
              <a href="{{ $articleUrl }}" style="display:inline-block; background-color:#111113; color:#ffffff; text-decoration:none; padding:12px 24px; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:1.2px;">
                Read Full Story &rarr;
              </a>
            </td>
          </tr>
          <tr>
            <td style="padding:20px 32px; background-color:#fafafa; border-top:1px solid #e4e4e7; font-size:12px; color:#71717a; line-height:1.6;">
              You are receiving this email because you subscribed to CityIcons notifications.
              <br>
              <a href="{{ $unsubscribeUrl }}" style="color:#52525b; text-decoration:underline;">Unsubscribe from future updates</a>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
