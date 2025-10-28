<!DOCTYPE html>
<html lang="en">

<head>
    <title>{{ $pageTitle ?? '' }}</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="{{ asset('/frontend/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('/frontend/css/owl.carousel.min.css') }}">
    <link rel="stylesheet" href="{{ asset('/frontend/css/owl.theme.default.min.css') }} ">
    <link rel="stylesheet" href="{{ asset('/frontend/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('/frontend/css/responsive.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300..700&display=swap" rel="stylesheet">
<link rel="icon" type="image/png" sizes="32x32" href="{{ url('/frontend/img/Fav_icon.png') }}">
</head>

<body>
    <!-- content_main -->
      @include('frontend.include.header')
       @yield('content')
        @include('frontend.include.footer')

        <script type="text/javascript" src="{{ asset('/frontend/js/jquery.min.js') }}"></script>
<script type="text/javascript" src="{{ asset('/frontend/js/owl.carousel.js') }}"></script>
<script type="text/javascript" src="{{ asset('/frontend/js/popper.min.js') }}"></script>
<script type="text/javascript" src="{{ asset('/frontend/js/bootstrap.min.js') }}"></script>
<script type="text/javascript" src="{{ asset('/frontend/js/custom.js') }}"></script>
 @stack('scripts')
</body>

</html>