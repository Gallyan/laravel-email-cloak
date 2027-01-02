@props([
    'email' => null,
    'level' => null,
    'label' => null,
])

{!! app(\Orsal\EmailCloak\EmailCloak::class)->renderOrText(
    $email,
    $level,
    $label ?? html_entity_decode(strip_tags($slot), ENT_QUOTES | ENT_HTML5),
    html_entity_decode($attributes->get('class', ''), ENT_QUOTES | ENT_HTML5),
) !!}
