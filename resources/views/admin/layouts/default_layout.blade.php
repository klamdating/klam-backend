<!DOCTYPE html>
    <html>
    <head>
	    <meta charset="utf-8" />
	    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
		<meta content="" name="description" />
	    <meta content="webthemez" name="author" />
	    <title>{{ env('APP_NAME') }}</title>


        <link href={{ asset('public/images/favicon-32x32.png') }} rel=icon sizes=32x32 type=image/png>
        <link href={{ asset('public/images/favicon-16x16.png') }} rel=icon sizes=16x16 type=image/png>
        <link href={{ asset('public/images/apple-touch-icon.png') }} rel=apple-touch-icon>

	    <link rel="shortcut icon" type="image/x-icon" href="{{ url('favicon.ico')}}">
	    <!-- Bootstrap Styles-->
	    <link href="{{ asset('public/assets/css/bootstrap.css') }}" rel="stylesheet" />
	    <!-- FontAwesome Styles-->
	    <link href="{{ asset('public/assets/css/font-awesome.css') }}" rel="stylesheet" />
	    <!-- Morris Chart Styles-->
	    <link href="{{ asset('public/assets/js/morris/morris-0.4.3.min.css') }}" rel="stylesheet" />
	    <!-- Custom Styles-->
	    <link href="{{ asset('public/assets/css/custom-styles.css') }}?id=<?php echo rand();  ?>" rel="stylesheet" />
	    <!-- Google Fonts-->
	    <link href='http://fonts.googleapis.com/css?family=Open+Sans' rel='stylesheet' type='text/css' />
	    <!--<link rel="stylesheet" href="{{ asset('public/assets/js/Lightweight-Chart/cssCharts.css') }}"> -->

		<script src="{{ asset('public/assets/js/jquery-3.7.1.min.js') }}"></script>
		<script src="{{ asset('public/assets/js/jquery-migrate.min.js') }}"></script>
	   
	
	    <script src="{{ asset('public/assets/js/bootstrap.min.js') }}"></script>

	    <link href="{{ asset('public/css/toastr.min.css') }}" rel="stylesheet">
	    <script src="{{ asset ('public/js/toastr.min.js') }}"></script>

	    <link href="{{ asset('public/assets/css/admin-custom.css') }}?id=<?php echo rand();  ?>" rel="stylesheet">
		<script src="{{ asset ('public/js/admin/jquery.validate.min.js') }}?id=<?php echo rand();  ?>"></script>
		<script src="{{ asset ('public/js/admin/jquery.validate_custom.min.js') }}?id=<?php echo rand();  ?>"></script>
		
	</head>
    <body>
    <div id="wrapper">
		@include('admin.include.header')

		@include('admin.include.sidebar')
		@include('flash-message')
	  <!-- Content Wrapper. Contains page content -->
		  <div id="page-wrapper">
			<!-- Content Header (Page header) -->
			@yield('content')
		  </div>
		<!-- /.content-wrapper -->
			@include('admin.include.footer')

		  <!-- /.control-sidebar -->
	</div>

    <!-- Metis Menu Js -->
    <script src="{{ asset('public/assets/js/jquery.metisMenu.js') }}"></script>
    <!-- Morris Chart Js -->
    <!-- <script src="{{ asset('public/assets/js/morris/raphael-2.1.0.min.js') }}"></script>
    <script src="{{ asset('public/assets/js/morris/morris.js') }}"></script> -->


	<script src="{{ asset('public/assets/js/easypiechart.js') }}"></script>
	<script src="{{ asset('public/assets/js/easypiechart-data.js') }}"></script>

	 <script src="{{ asset('public/assets/js/Lightweight-Chart/jquery.chart.js') }}"></script>

    <!-- Custom Js -->
    <script src="{{ asset('public/assets/js/custom-scripts.js') }}"></script>


    <!-- Chart Js -->
    <!--
    <script type="text/javascript" src="{{ asset('public/assets/js/chart.min.js') }}"></script>
    <script type="text/javascript" src="{{ asset('public/assets/js/chartjs.js') }}"></script>
    -->

<script src="{{ asset ('public/assets/js/bootstrap-datepicker.js') }}"></script>
	<link href="{{ asset('public/assets/css/bootstrap-datepicker.css') }}" rel="stylesheet">
<script type="text/javascript">
    $(function() {
	
		var elem = document.getElementsByClassName("active-menu");
		if(elem.length)
		elem[0].scrollIntoView(); 

        $('#from').datepicker({
            format: "yyyy-mm-dd",
            clearBtn: true
        }).on('changeDate', function(selected){
            $('#to').datepicker('setStartDate', selected.date);
        });
        $('#to').datepicker({
            format: "yyyy-mm-dd",
            clearBtn: true
        }).on('changeDate', function(selected){
            $('#from').datepicker('setEndDate', selected.date);
        });
        <?php if(isset($_GET['from']) && $_GET['from'] !=''){ ?>
            $('#to').datepicker('setStartDate', <?php echo "'".$_GET['from']."'"; ?>);
        <?php } ?>
        <?php if(isset($_GET['to']) && $_GET['to'] !=''){ ?>
            $('#from').datepicker('setEndDate', <?php echo "'".$_GET['to']."'"; ?>);
        <?php } ?>
        checkDate();
    });

    function checkDate(){
         //Select the date fields by ID
        var fromDateField = $('#from');
        var toDateField = $('#to');

        // Attach an event listener to the "to" date field
        toDateField.on('change', function() {
            checkDate2();
        });
        checkDate2();
        function checkDate2(){
            var fromDateValue = new Date(fromDateField.val());
            var toDateValue = new Date(toDateField.val());

            if (fromDateValue > toDateValue) {
                alert('To date cannot be less than From date.');
                toDateField.val(''); // Clear the "to" date field
                return false;
            }
            return true;
        }
    }

        $(document).ready(function () {
            // Toggle the 'toggle_sidebar' class on the body element
            $('#sideNav').on('click', function () {
                $('body').toggleClass('toggle_sidebar');
            });
        });
   
</script>

    </body>
</html>
