<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="ltr">
<head>
    <!-- REQUIRED META TAGS -->
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- CUSTOM STYLE -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('themes/default/css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('themes/default/css/custom.css') }}">
    <!-- PAGE TITLE -->
    <title>{{ Settings::group('company')->get('company_name') }}</title>

    <!-- FAV ICON -->
    <link rel="icon" type="image" href="{{ $favicon }}">
    <style>
        .track-img {
            text-align: center;
            display: grid;
            place-content: center;
        }
    </style>
    @if (!blank($analytics))
        @foreach ($analytics as $analytic)
            @if (!blank($analytic->analyticSections))
                @foreach ($analytic->analyticSections as $section)
                    @if ($section->section == \App\Enums\AnalyticSection::HEAD)
                        {!! $section->data !!}
                    @endif
                @endforeach
            @endif
        @endforeach
    @endif
</head>

<body>
    @if (!blank($analytics))
        @foreach ($analytics as $analytic)
            @if (!blank($analytic->analyticSections))
                @foreach ($analytic->analyticSections as $section)
                    @if ($section->section == \App\Enums\AnalyticSection::BODY)
                        {!! $section->data !!}
                    @endif
                @endforeach
            @endif
        @endforeach
    @endif

<!-- Add New Code -->
<script>

// function createButton(){
//   var crtBtn = document.createElement('div');
//   crtBtn.setAttribute('class','post-ship-btn');
//   var crtbtnimg = document.createElement('img');
//   crtbtnimg.setAttribute('src','https://kr-shipmultichannel.s3-ap-southeast-1.amazonaws.com/shiprocket-fronted/track_parcel_white.png');
//   crtBtn.innerHTML = 'Track';
//   crtBtn.appendChild(crtbtnimg);

//   document.body.appendChild(crtBtn);
// }

function createPostShipPopup(){

    var createPostShipbox = document.createElement('div');
    createPostShipbox.setAttribute('class','post-ship-box-wrp');

    var crttrcimgWrp = document.createElement('div');
    crttrcimgWrp.setAttribute('class','track-img');
    var crttrcimg = document.createElement('img');
    crttrcimg.setAttribute('src','https://kr-shipmultichannel.s3-ap-southeast-1.amazonaws.com/shiprocket-fronted/track_parcel.png');
    crttrcimgWrp.appendChild(crttrcimg);
    createPostShipbox.appendChild(crttrcimgWrp);

    var crtCloseBtn = document.createElement('span');
    crtCloseBtn.setAttribute('class','close-post-ship-popup');

    var createHead = document.createElement('h1');
    createHead.setAttribute('class','post-ship-heading');
    createHead.innerHTML = 'Track your order';
    createPostShipbox.appendChild(createHead);

    var createSearchByInput = document.createElement('div');
    createSearchByInput.setAttribute('class','search-by-txt');

    var createSearchByTxtInput = document.createElement('input');
    createSearchByTxtInput.type = 'text';
    createSearchByTxtInput.placeholder = 'Enter AWB Number';
    createSearchByInput.appendChild(createSearchByTxtInput);

    var errText = document.createElement('div');
    errText.setAttribute('class','err-text');
    errText.innerHTML = 'Please Enter Awb Number';
    createSearchByInput.appendChild(errText);

    createPostShipbox.appendChild(createSearchByInput);

    var createSearchbtnwrp = document.createElement('div');
    createSearchbtnwrp.setAttribute('class','search-button-wrp');

    var createSearchBtn = document.createElement('button');

    createSearchBtn.innerHTML = 'Submit';
    createSearchBtn.type = 'button';
    createSearchBtn.setAttribute('class','post-ship-submit');
    createSearchbtnwrp.appendChild(createSearchBtn);

    createPostShipbox.appendChild(createSearchbtnwrp);
    createPostShipbox.appendChild(crtCloseBtn);

    document.body.appendChild(createPostShipbox);

}

window.addEventListener('DOMContentLoaded', (event) => {
    var createPostShipCss= document.createElement('link');
    createPostShipCss.setAttribute('rel','stylesheet');
    createPostShipCss.setAttribute('href','https://kr-shipmultichannel-mum.s3-ap-south-1.amazonaws.com/shiprocket-fronted/shiprocket_post_ship.css');
    document.body.appendChild(createPostShipCss);
    if(window.innerWidth > 440)
    {
        // createButton();
        createPostShipPopup();
        changeData();

        setTimeout(function(){
            var trackDate= new XMLHttpRequest();
            trackDate.open("POST", 'https://apiv2.shiprocket.in/v1/open/');
            var data = new FormData();
            data.append('widget_created_at',1);
            data.append('domain_name', window.location.hostname);
            trackDate.send(data);
            var ptShpBtn= document.querySelector('.post-ship-btn');
            var ptShpBx = document.querySelector('.post-ship-box-wrp');
            ptShpBtn.addEventListener('click',function(){
                ptShpBx.classList.toggle('active');
                this.classList.toggle('hide-btn');
            });
            document.querySelector('.close-post-ship-popup').addEventListener('click',function(){
                ptShpBtn.classList.remove('hide-btn');
                ptShpBx.classList.remove('active');
            });
            var getAwbData = document.querySelector('.search-button-wrp button');
            getAwbData.addEventListener('click', function() {
                var awbData = document.querySelector('.search-by-txt input').value;
                if(awbData != ""){
                    window.open('https://shadowfax.in/track-order/'+awbData, "_blank");
                    document.querySelector('.err-text').classList.remove('active');
                }
                else{
                    document.querySelector('.err-text').classList.add('active');
                }
            });
        },500);
    }

});

function changeData()
{
    document.querySelector('.post-ship-btn').style.backgroundColor = '#fac423';
    document.querySelector('.post-ship-btn').style.color = '#ffffff';
    document.querySelector('.post-ship-box-wrp').style.backgroundColor = '#ffffff';
    document.querySelector('.post-ship-box-wrp div').style.color = '#fac423';
    document.querySelector('.post-ship-box-wrp h1').style.color='#fac423';
    document.querySelector('.post-ship-box-wrp button').style.backgroundColor = '#fac423';
    document.querySelector('.post-ship-box-wrp button').style.color = '#ffffff';
}

</script>
    <!-- End New Code -->

    <div id="app">
        <default-component />
    </div>

    @if (!blank($analytics))
        @foreach ($analytics as $analytic)
            @if (!blank($analytic->analyticSections))
                @foreach ($analytic->analyticSections as $section)
                    @if ($section->section == \App\Enums\AnalyticSection::FOOTER)
                        {!! $section->data !!}
                    @endif
                @endforeach
            @endif
        @endforeach
    @endif
    <script>
        const APP_URL = "{{ env('MIX_HOST') }}";
        const APP_DEMO = "{{ env('MIX_DEMO') }}";
        const APP_KEY = "{{ env('MIX_API_KEY') }}";
    </script>

    <script src="{{ asset('js/app.js') }}"></script>
    <script src="{{ asset('js/jquery.min.js') }}"></script>
    <script src="{{ asset('themes/default/js/jquery-v3.7.1.min.js') }}"></script>
    <script src="{{ asset('themes/default/js/drawer.js') }}"></script>
    <script src="{{ asset('themes/default/js/modal.js') }}"></script>
    <script src="{{ asset('themes/default/js/jqueryScript.js') }}"></script>
    <script src="{{ asset('themes/default/js/tabs.js') }}"></script>
    <script src="{{ asset('themes/default/js/jqueryDropdown.js') }}"></script>
    <script src="{{ asset('themes/default/js/apexcharts/apexcharts.min.js') }}"></script>

</body>
</html>
