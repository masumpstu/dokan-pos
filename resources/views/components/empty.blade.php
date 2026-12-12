@props(['text' => null, 'icon' => 'box'])
<div class="py-12 text-center muted"><x-icon :name="$icon" class="w-10 h-10 mx-auto mb-2 opacity-50"/>{{ $text ?? __('কিছু পাওয়া যায়নি') }}</div>
