<x-mail::message>
{!! nl2br(e($body)) !!}

Cordialement,<br>
L’équipe de {{ config('besyp.short_name') }}
</x-mail::message>
