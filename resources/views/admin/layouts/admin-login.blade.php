<!DOCTYPE html>

    <html lang="en">

    <head>

        <meta charset="UTF-8">

    	<title>{{ env('APP_NAME') }}</title>

        <link href={{ asset('/images/favicon-32x32.png') }} rel=icon sizes=32x32 type=image/png>

        <link href={{ asset('/images/favicon-16x16.png') }} rel=icon sizes=16x16 type=image/png>

        <link href={{ asset('/images/apple-touch-icon.png') }} rel=apple-touch-icon>

        <meta content='width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no' name='viewport'>

		<meta name="csrf-token" content="{{ csrf_token() }}">

		<link rel="shortcut icon" type="image/x-icon" href="{{ url('favicon.ico')}}">

        <!-- Bootstrap Styles-->

	    <link href="{{ asset('public/assets/css/bootstrap.css') }}" rel="stylesheet" />

	    <!-- FontAwesome Styles-->

	    <link href="{{ asset('public/assets/css/font-awesome.css') }}" rel="stylesheet" />

	    <!-- Morris Chart Styles-->

	    <!--<link href="{{ asset('assets/js/morris/morris-0.4.3.min.css') }}" rel="stylesheet" />-->

	    <!-- Custom Styles-->

	    <link href="{{ asset('public/assets/css/custom-styles.css') }}" rel="stylesheet" />

	    <!-- Google Fonts-->

	    <link href='https://fonts.googleapis.com/css?family=Open+Sans' rel='stylesheet' type='text/css' />

	    <!--<link rel="stylesheet" href="{{ asset('assets/js/Lightweight-Chart/cssCharts.css') }}">-->



	    <!-- REQUIRED JS SCRIPTS -->

		<script src="{{ asset('public/assets/js/jquery-1.10.2.js') }}"></script>

	    <!-- Bootstrap Js -->

	    <script src="{{ asset('public/assets/js/bootstrap.min.js') }}"></script>



	    <link href="{{ asset('public/css/toastr.min.css') }}" rel="stylesheet">

	    <script src="{{ asset ('public/js/toastr.min.js') }}"></script>

		

		

		<script src="{{ asset ('public/js/admin/jquery.validate.min.js') }}?id=<?php echo rand();  ?>"></script>

		<script src="{{ asset ('public/js/admin/jquery.validate_custom.min.js') }}?id=<?php echo rand();  ?>"></script>

		

	    <link href="{{ asset('public/assets/css/admin-custom.css') }}" rel="stylesheet">

    </head>

    <body class="hold-transition login-page">

        <div class="login-box">

            <div class="login-logo">

				<img src="{{ asset('public/images/logo.png')}}" alt="Logo" width="200" />

            </div>

            <!-- /.login-logo -->



            <div class="login-box-body ">

				@include('flash-message')

				<div class="panel panel-default">

	                @yield('content')

	            </div>

            </div>

            <!-- /.login-box-body -->

        </div>



		<script>

			$("document").ready(function(){
			// 	fetch("{{ url('/generate-captcha') }}")
            // .then(response => response.json())
            // .then(data => {
            //     document.getElementById('captcha-text').textContent = data.captcha;
            // });
				setTimeout(function(){

					$(".message").fadeOut('fast');

				}, 3000 ); // 5 secs

			});

		</script>

    </body>

</html>

