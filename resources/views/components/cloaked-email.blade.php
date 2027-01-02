@props([
    'email' => null,
    'level' => null,
    'label' => null,
])

{!! app(\Orsal\EmailCloak\EmailCloak::class)->renderOrText($email, $level, $label) !!}
