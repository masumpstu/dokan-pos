<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="{{ setting('color_primary') }}">
<link rel="manifest" href="{{ url('/manifest.webmanifest') }}">
<link rel="icon" href="{{ upload_url(setting('favicon'), asset('icons/icon-192.png')) }}">
<link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
@include('partials.theme')
@vite(['resources/css/app.css', 'resources/js/app.js'])
<script>try{var d=localStorage.getItem('dark');if(d==='1'||(d===null&&{{ setting('dark_mode_default') === '1' ? 'true' : 'false' }}))document.documentElement.classList.add('dark');var s=localStorage.getItem('scale');if(s)document.documentElement.style.setProperty('--scale',s)}catch(e){}</script>
