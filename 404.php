<?php
http_response_code(404);
header('X-Robots-Tag: noindex');
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Page not found · Vikas Giri</title>
  <meta name="robots" content="noindex">
  <link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; font: 16px/1.6 "Segoe UI", system-ui, -apple-system, sans-serif; color: #EEF1F7;
      background: radial-gradient(60% 50% at 50% 35%, rgba(79,124,255,.35), transparent 70%), #05070F; text-align: center; }
    .code { font: 800 clamp(80px, 18vw, 160px)/1 system-ui, sans-serif; letter-spacing: -.05em; background: linear-gradient(100deg, #6E95FF, #9B7BFF 55%, #22C55E); -webkit-background-clip: text; background-clip: text; color: transparent; }
    h1 { margin: 14px 0 6px; font-size: 24px; } p { margin: 0 0 26px; color: #A9B1C3; }
    a { display: inline-block; padding: 12px 22px; border-radius: 999px; background: #4F7CFF; color: #fff; text-decoration: none; font-weight: 600; }
  </style>
</head>
<body>
  <main>
    <div class="code">404</div>
    <h1>This page doesn't rank anywhere</h1>
    <p>The page you're looking for was moved or never existed.</p>
    <a href="/">Back to the homepage</a>
  </main>
</body>
</html>
