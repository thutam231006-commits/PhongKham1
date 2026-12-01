<x-mail::message>
# Yêu cầu tư vấn mới

Bạn vừa nhận được một yêu cầu tư vấn từ khách hàng trên {{ config('app.name') }}.

**Họ và tên:** {{ $name }}  
**Email:** {{ $email }}  
**Số điện thoại:** {{ $phone ?: 'Không cung cấp' }}

**Nội dung:**

{{ $message }}

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
