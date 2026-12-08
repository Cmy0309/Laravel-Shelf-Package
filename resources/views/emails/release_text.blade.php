{{-- Plain text for the in-app message (content_type text). The unit lines are not HTML, so not escaped. --}}
{!! $titles !!}
{{ __('shelf::email.release_text.total', ['count' => $count]) }}
{{ __('shelf::email.release_text.calendar', ['url' => $url]) }}
