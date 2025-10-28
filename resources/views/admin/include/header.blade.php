<nav class="navbar navbar-default top-navbar" role="navigation">
    <div class="navbar-header">
        <button type="button" class="navbar-toggle" data-toggle="collapse" data-target=".sidebar-collapse">
            <span class="sr-only">Toggle navigation</span>
            <span class="icon-bar"></span>
            <span class="icon-bar"></span>
            <span class="icon-bar"></span>
        </button>
        <a class="navbar-brand" href="{{ url("/")}}"><img src="{{ asset('/images/logo.png')}}" alt="Logo" width="200" /></a>

        <div id="sideNav" href="">
            <i class="fa fa-bars icon"></i>
        </div>
    </div>
	<div class="head_right">
		<?php  $totalUnreadNotifi  = get_notification_count(1); ?>
		<span class="head_right_user">Welcome <?php echo (auth()->user()->first_name); ?> <?php echo (auth()->user()->last_name); ?></span>
		<!-- @can('NOTIFICATION_LIST')
		<a href="{{ url("/")}}/admin/list-notification" class="header_notofication"><i class="fa fa-bell-o" aria-hidden="true"></i><?php if($totalUnreadNotifi > 0){
		?><span class="notifocaton_count"><?php echo $totalUnreadNotifi; ?></span><?php	}; ?></a>
		@endcan -->
	<ul class="nav navbar-top-links navbar-right">
        <li class="dropdown">
            <a class="dropdown-toggle" data-toggle="dropdown" href="#" aria-expanded="false">
                <i class="fa fa-user fa-fw"></i> <i class="fa fa-caret-down"></i>
				
            </a>
            <ul class="dropdown-menu dropdown-user">
			 <li><a href="{{ Route('edit-profile') }}"><i class="fa fa-user fa-fw"></i> My Profile</a>
                </li>
				  <li><a href="{{ Route('change-password') }}"><i class="fa fa-lock fa-fw"></i> Change Password</a>
                </li>
                <!--@can('USER_PROFILE')-->
               
                <!--@endcan-->
                <!--@can('USER_CHANGE_PASSWORD')-->
              
                <!--@endcan-->
                <li class="divider"></li>
                <li><a href="{{ Route('admin.logout') }}"><i class="fa fa-sign-out fa-fw"></i> Logout</a>
                </li>
            </ul>
            <!-- /.dropdown-user -->
        </li>
        <!-- /.dropdown -->
    </ul>
	</div>
</nav>
