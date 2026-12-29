<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<title>MOLOFY</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<style>
@media only screen and (max-width: 620px) {
.wrapper-cell { padding: 0 !important; }
.card { width: 100% !important; }
}
@media only screen and (max-width: 500px) {
.content-cell { padding: 36px 20px 24px !important; }
.content-cell h1 { font-size: 28px !important; }
.logo { width: 176px !important; height: auto !important; }
}
</style>
</head>
<body>
<table class="wrapper" width="100%" cellpadding="0" cellspacing="0" role="presentation" bgcolor="#ebe2d2">
<tr>
<td class="wrapper-cell" align="center">
<table class="card" align="center" width="600" cellpadding="0" cellspacing="0" role="presentation" bgcolor="#fcf8f1">
<tr>
<td class="header" align="center" bgcolor="#0c2340">
<a href="{{ route('home') }}">
<img src="https://molofy.buildsite.in/images/logo.png" class="logo" width="220" height="55" alt="MOLOFY">
</a>
</td>
</tr>
<tr>
<td class="content-cell" align="center" bgcolor="#fcf8f1">
{!! Illuminate\Mail\Markdown::parse($slot) !!}

{!! $subcopy ?? '' !!}
</td>
</tr>
<tr>
<td class="footer" align="center" bgcolor="#f3ebe0">
<p><a href="{{ route('legal.terms') }}">{{ __('Terms') }}</a> &nbsp;&middot;&nbsp; <a href="{{ route('legal.privacy') }}">{{ __('Privacy Policy') }}</a></p>
<p class="copyright">{{ __('© :year MOLOFY. All rights reserved.', ['year' => now()->year]) }}</p>
</td>
</tr>
</table>
</td>
</tr>
</table>
</body>
</html>
