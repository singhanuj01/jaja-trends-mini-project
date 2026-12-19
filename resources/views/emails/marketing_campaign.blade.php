@component('mail::message')
# {{ $campaign->title }}

{!! nl2br(e($campaign->message_body)) !!}

@if($campaign->product_link)
@component('mail::button', ['url' => $campaign->product_link])
View Product
@endcomponent
@endif

@if($campaign->image)
![Campaign Image]({{ asset('storage/' . $campaign->image) }})
@endif

You are receiving this email from JAJA Trends Private Limited. To unsubscribe, please contact support.

Thanks,<br>
{{ config('app.name') }}
@endcomponent
