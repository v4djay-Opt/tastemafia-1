<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Staff sign-in — Taste Mafiaa</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@1,700;1,800&family=Inter:wght@400;600&display=swap" rel="stylesheet">
@vite(['resources/css/app.css'])</head><body>
<div style="max-width:380px;margin:8dvh auto;padding:0 20px">
  <a class="wordmark" href="/">Taste Mafiaa</a>
  <div class="card" style="margin-top:24px">
    <h2 style="margin-bottom:14px">Staff sign-in</h2>
    @if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
    <form method="post">@csrf
      <label class="lbl">Email</label><input class="f" type="email" name="email" required autofocus>
      <label class="lbl">Password</label><input class="f" type="password" name="password" required>
      <button class="btn btn-primary" style="width:100%;margin-top:18px">Sign in</button>
    </form>
  </div>
</div></body></html>
