@component('mail::message')
# New contact message

**From:** {{ $name }} ({{ $email }})
**Subject:** {{ $subjectLine }}

{{ $body }}
@endcomponent
