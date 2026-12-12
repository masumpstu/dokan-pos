@php($s = \App\Support\Settings::all())
<style>
@if(!empty($s['custom_font_file']) && !empty($s['custom_font_name']))
@font-face{font-family:'{{ $s['custom_font_name'] }}';src:url('{{ upload_url($s['custom_font_file']) }}');font-display:swap}
@endif
:root{--primary:{{ $s['color_primary'] }};--secondary:{{ $s['color_secondary'] }};--bg:{{ $s['color_bg'] }};--surface:{{ $s['color_surface'] }};--text:{{ $s['color_text'] }};--font-heading:'{{ $s['font_heading'] }}';--font-body:'{{ $s['font_body'] }}';--fs-desktop:{{ (int) $s['font_size_desktop'] }}px;--fs-mobile:{{ (int) $s['font_size_mobile'] }}px;--lh:{{ (float) $s['line_height'] }};--radius:{{ (int) $s['radius'] }}px}
</style>
