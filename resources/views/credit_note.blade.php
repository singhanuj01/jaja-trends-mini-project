@php
    $orderType = [ 5 =>'Delivery', 10=> 'Pickup'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Jaja-Trends </title>
    <style>
        @font-face {
        font-family: "urban";
            src: url("{{asset('fonts/Urbanist-Regular.ttf')}}") format('truetype');
        }
        .symbols { font-family: DejaVu Sans, sans-serif; }
        *, ::before, ::after { box-sizing: border-box;border-width: 0;border-style: solid;border-color: #8a8b8d;
        }*::before, *::after {display: inline-block;}
        *, :after, :before {border: 0 solid #8a8b8d;box-sizing: border-box;}
        html {-webkit-text-size-adjust: 100%;font-feature-settings: normal;-webkit-tap-highlight-color: transparent;font-variation-settings: normal;line-height: 1.5;-moz-tab-size: 4;-o-tab-size: 4;tab-size: 4;}
        body {--tw-bg-opacity: 1;background-color: rgb(255 255 255 / var(--tw-bg-opacity));font-family: "urban", sans-serif;font-size: 1rem;font-weight: 400;line-height: 1.5rem;scroll-behavior: smooth;margin:0}
        .modal-body { padding: 1rem;max-width:300px!important;margin-left:30%}
        .text-center {text-align: center;}
        .pb-3\.5 {padding-bottom: .875rem;}
        .border-gray-400 {--tw-border-opacity: 1;border-color: rgb(156 163 175 / var(--tw-border-opacity));}
        .border-dashed { border-style: dashed!important;}
        .border-b {border-bottom-width: 1px;}
        .w-full{width: 100%;}
        .text-heading {--tw-text-opacity: 1;color: rgb(31 31 57 / var(--tw-text-opacity));}
        .text-xs {font-size: .75rem;line-height: 1rem;}
        .py-1 {padding-bottom: .25rem;padding-top: .25rem;}
        .border-gray-400 {--tw-border-opacity: 1;border-color: rgb(156 163 175 / var(--tw-border-opacity));}
        .border-dashed {border-style: dashed;}
        .border-t {border-top-width: 1px;}
        .border-b {border-bottom-width: 1px;}
        table { border-collapse: collapse;border-color: inherit;text-indent: 0;}
        .pb-1 {padding-bottom: .25rem;}.pr-1 {padding-right: .25rem;}
        .pt-1 {padding-top: .25rem;font-weight: 400; font-size: .75rem;}
        .items-end {align-items: flex-end;}.flex-col {flex-direction: column;}
        .flex {display: flex;}.rounded-none {border-radius: 0;}.max-w-\[\302px\] {max-width: 302px;}
        .modal-dialog {--tw-bg-opacity: 1;background-color: rgb(255 255 255 / var(--tw-bg-opacity));border-radius: .5rem;margin-left: auto;margin-right: auto;max-width: 32rem;transition-duration: .3s;transition-property: color, background-color, border-color, text-decoration-color, fill, stroke, opacity, box-shadow, transform, filter, -webkit-backdrop-filter;transition-property: color, background-color, border-color, text-decoration-color, fill, stroke, opacity, box-shadow, transform, filter, backdrop-filter;transition-property: color, background-color, border-color, text-decoration-color, fill, stroke, opacity, box-shadow, transform, filter, backdrop-filter, -webkit-backdrop-filter;transition-property: all;transition-timing-function: cubic-bezier(.4,0,.2,1);transition-timing-function: linear;width: 100%;}
        .justify-between {justify-content: space-between;}
        .leading-\[10px\] {line-height: 10px;}
        .font-normal {font-weight: 400;}.text-\[8px\] {font-size: 8px;}
        .text-left {text-align: left;}.w-\[46px\] {width: 46px;}
        blockquote, dd, dl, figure, h1, h2, h3, h4, h5, h6, hr, p, pre {margin: 0;}
        .leading-4 {line-height: 1rem;}
        .font-normal {font-weight: 400;}
        td:first{width: 50%;}
        .uppercase{text-transform: uppercase;}
        .capitalize{text-transform: capitalize;}
        .text-\[8px\] {font-size: 8px;}
        .text-left {text-align: left;}
        .w-\[46px\] {width: 46px;}
    </style>
</head>
<body>
@if(!is_array($order) && !blank($order))
<div class="modal-body">
    <div class="text-center pb-3.5 border-b border-dashed border-gray-400">
    <div class="text-center pb-3.5 border-b border-dashed border-gray-400">
        <h2 class="font-bold mb-4">Credit Note</h2>
       
    </div>
        <h3 class="mb-1 text-left font-normal">Jaja Trends</h3>
        <h4 class="text-sm font-normal">
            Khesra No 2175, Khata No 305, Singiyahi Janakpur Road, Pupri, Sitamarhi, Bihar, India 843320
        </h4>
        <h5 class="text-sm font-normal">Tel: +91 8447182141</h5>
        <h5 class="text-sm font-normal">GSTN: 10AAECJ9390H1ZJ</h5>
    
    </div>
    <table class="w-full my-1.5">
        <tr>
            <td class="text-xs text-left py-0.5 text-heading">Order ID #{{$order->order_serial_no}}</td>
            <td class="text-xs text-left py-0.5 text-heading">Bill No {{$order->bill_no}}</td>
        </tr>
        <tr>
            <td class="text-xs text-left py-0.5 text-heading">{{date('d-m-Y',strtotime($order->order_datetime))}}</td>
            <td class="text-xs text-right py-0.5 text-heading">{{date('h:i A',strtotime($order->order_datetime))}}</td>
        </tr>
    </table>
    <table class="w-full">
        <thead class="border-t border-b border-dashed border-gray-400">
            <tr>
                <th scope="col" class="py-1 font-normal text-xs capitalize text-left text-heading w-8">qty</th>
                <th scope="col" class="py-1 font-normal text-xs capitalize flex items-center justify-between text-heading">
                    <span>Product Description</span>
                    <span>Price</span>
                </th>
            </tr>
        </thead>
        <tbody class="border-b border-dashed border-gray-400">
            @foreach($order->orderProducts as $orderProduct)
                <tr>
                    <td class="text-left font-normal align-top py-1">
                        <p class="text-xs leading-5 text-heading">{{ $orderProduct->quantity }}</p>
                    </td>
                    <td class="text-left font-normal align-top py-1">
                        <div class="flex items-center justify-between">
                            <p class="text-xs leading-5 text-heading">{{ $orderProduct->product->name }} {{ $orderProduct->variation_names }} HSN Code - {{ $orderProduct->product->hsncode }}</p>
                            <p class="text-xs leading-5 text-heading"><span class="symbols">₹</span> {{number_format((float)$orderProduct->subtotal, 2, '.', '')}}</p>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="py-2 pl-7">
        <table class="w-full">
            <tr>
                <td class="text-xs text-left py-0.5 uppercase text-heading">Subtotal:</td>
                <td class="text-xs text-right py-0.5 text-heading"><span class="symbols">₹</span> {{number_format((float)$order->subtotal, 2, '.', '')}}</td>
            </tr>
            @if($order->address[1]->state != 'Bihar')
                <tr>
                    <td class="text-xs text-left py-0.5 uppercase text-heading">IGST: </td>
                    <td class="text-xs text-right py-0.5 text-heading"><span class="symbols">₹</span> {{number_format((float)$order->tax, 2, '.', '')}}</td>
                </tr>
            @else
                <tr>
                    <td class="text-xs text-left py-0.5 uppercase text-heading">CGST: </td>
                    <td class="text-xs text-right py-0.5 text-heading"><span class="symbols">₹</span> {{number_format((float)$order->tax/2, 2, '.', '')}}</td>
                </tr>
                <tr>
                    <td class="text-xs text-left py-0.5 uppercase text-heading">SGST: </td>
                    <td class="text-xs text-right py-0.5 text-heading"><span class="symbols">₹</span> {{number_format((float)$order->tax/2, 2, '.', '')}}</td>
                </tr>
            @endif
            <tr>
                <td class="text-xs text-left py-0.5 uppercase text-heading">Discount:</td>
                <td class="text-xs text-right py-0.5 text-heading"><span class="symbols">₹</span> {{number_format((float)$order->discount, 2, '.', '')}}</td>
            </tr>
            <tr>
                <td class="text-xs text-left py-0.5 uppercase text-heading">Shipping Charge: </td>
                <td class="text-xs text-right py-0.5 text-heading"><span class="symbols">₹</span> {{number_format((float)$order->shipping_charge, 2, '.', '')}}</td>
            </tr>
            <tr>
                <td class="text-xs text-left py-0.5 font-bold uppercase text-heading">Total: </td>
                <td class="text-xs text-right py-0.5 font-bold text-heading"><span class="symbols">₹</span> {{number_format((float)$order->total, 2, '.', '')}}</td>
            </tr>
        </table>
    </div>
    <div class="text-xs py-1 border-t border-b border-dashed border-gray-400 text-heading">
        <table>
            <tbody>
                <tr>
                    <td class="pt-1 pb-1 pr-1">Order Type:</td>
                    <td class="pt-1 pb-1">{{ $orderType[$order->order_type] }}</td>
                </tr>
                <tr>
                    <td class="pt-1 pb-1 pr-1">Payment Type:</td>
                    <td class="pt-1 pb-1">{{$order->payment_method == 1 ? 'Cash On Delivery':'Prepaid' }}</td>
                </tr>
                <tr>
                    <td class="pt-1 pb-1 pr-1">Order Date Time:</td>
                    <td class="pt-1 pb-1">{{date('h:i A, d-m-Y',strtotime($order->order_datetime))}}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="text-xs py-1 border-b border-dashed border-gray-400 text-heading">
        <table>
            <tbody>
                <tr>
                    <td class="pt-1 pb-1 pr-1">Customer:</td>
                    <td class="pt-1 pb-1">{{$order->address[0]->full_name}}</td>
                </tr>
                <tr>
                    <td class="pt-1 pb-1 pr-1">Phone:</td>
                    <td class="pt-1 pb-1">{{$order->address[0]->country_code .$order->address[0]->phone }}</td>
                </tr>
                <tr>
                    <td class="pt-1 pb-1 pr-1">Address:</td>
                    <td class="pt-1 pb-1">
                        <span>{{$order->address[0]->address}},</span>
                        <span>{{$order->address[0]->city}},</span>
                        <span>{{$order->address[0]->state}},</span>
                        <span>{{$order->address[0]->country}},</span>
                        <span>{{$order->address[0]->zip_code}}</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="text-center pt-2 pb-4">
        <p class="text-[11px] leading-[14px] capitalize text-heading">Thank You</p>
        <p class="text-[11px] leading-[14px] capitalize text-heading">Please Come Again</p>
    </div>
    <div class="flex flex-col items-end" style="display:flex;flex-direction:column;align-items:flex-end;float:right">
        <h5 class="text-[8px] font-normal text-left w-[46px] leading-[10px]" style="font-size: 10px;text-align:right">Powered by</h5>
        <h6 class="text-xs font-normal leading-4">Jaja Trends</h6>
    </div>
</div>
@endif
</body>
</html>
