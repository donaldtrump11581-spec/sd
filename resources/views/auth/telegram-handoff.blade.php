<!doctype html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b1118">
    <title>Doorgaan naar Mashal Studio</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:#0b1118;color:#f5f7fa;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
        main{width:min(100%,520px);padding:38px 28px;border:1px solid #34414d;border-radius:28px;background:linear-gradient(145deg,#17232e,#101820);text-align:center;box-shadow:0 24px 80px #0006}
        .logo{width:88px;height:88px;margin:0 auto 24px;border-radius:50%;display:grid;place-items:center;background:linear-gradient(145deg,#39b9f4,#0877c9);font-size:42px}
        h1{font-size:30px;line-height:1.15;margin:0 0 14px}p{color:#aab7c4;line-height:1.6;margin:0 0 28px}
        button{width:100%;border:0;border-radius:15px;padding:18px 20px;background:linear-gradient(90deg,#35b5ed,#168ed0);color:white;font-size:17px;font-weight:750}
        small{display:block;color:#81909e;margin-top:22px;line-height:1.5}
    </style>
</head>
<body>
<main>
    <div class="logo" aria-hidden="true">➤</div>
    <h1>Doorgaan naar Mashal Studio</h1>
    <p>Je Telegram-account is bevestigd. Tik hieronder om je beveiligde login af te ronden.</p>
    <form method="POST" action="{{ route('auth.telegram.handoff.complete', ['token' => $token]) }}">
        @csrf
        <button type="submit">Veilig doorgaan</button>
    </form>
    <small>Deze link kan maar één keer worden gebruikt en verloopt automatisch.</small>
</main>
</body>
</html>
