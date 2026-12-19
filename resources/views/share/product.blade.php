<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $shareTitle }} {{ $product->name }}</title>
    <meta name="description" content="{{ $shareDescription }}">
    <meta itemprop="name" content="{{ $shareTitle }}">
    <meta itemprop="description" content="{{ $shareDescription }}">
    <meta itemprop="image" content="{{ $image }}">

    <!-- Open Graph Meta Tags (MOST IMPORTANT) -->
    <meta property="og:type" content="product">
    <meta property="og:site_name" content="Jaja Trends">
    <meta property="og:title" content="{{ $shareTitle }}">
    <meta property="og:description" content="{{ $shareDescription }}">
    <meta property="og:image" content="{{ $image }}">
    <meta property="og:image:url" content="{{ $image }}">
    <meta property="og:image:secure_url" content="{{ $image }}">
    <meta property="og:image:type" content="{{ $imageType }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ $product->name }}">
    <meta property="og:url" content="{{ $shareUrl }}">
    <link rel="canonical" href="{{ $shareUrl }}">

    <!-- Extra (helps in some platforms) -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $shareTitle }}">
    <meta name="twitter:description" content="{{ $shareDescription }}">
    <meta name="twitter:image" content="{{ $image }}">
    <meta name="twitter:image:src" content="{{ $image }}">
    <meta name="twitter:url" content="{{ $shareUrl }}">

    <!-- Force image load -->
    <link rel="preload" as="image" href="{{ $image }}">

</head>

<body>

    <!-- Fallback UI (user open kare to ye dikhe) -->
    <div style="text-align:center; padding:40px; font-family:Arial; max-width:480px; margin:auto;">

        <img src="{{ $image ?: asset('default.jpg') }}" alt="{{ $product->name }}" style="width:100%; max-height:420px; border-radius:16px; object-fit:cover; display:block; margin:auto;">

        <h2 style="margin-top:24px; font-size:24px; font-weight:700; letter-spacing:0.02em; line-height:1.2;">
            Shop With Jaja Trends!
        </h2>

        <h3 style="margin-top:14px; font-size:20px; font-weight:800; color:#111; line-height:1.3;">
            <strong>{{ $product->name }}</strong>
        </h3>

        <p style="font-size:22px; color:#1c7c2d; font-weight:800; margin-top:8px;">
            <strong>{{ $price ?: '₹0.00' }}</strong>
        </p>

        <a href="{{ $productUrl }}"
           style="display:inline-block; margin-top:20px; padding:10px 20px; background:black; color:white; text-decoration:none; border-radius:5px;">
            View Product
        </a>

    </div>

</body>
</html>
