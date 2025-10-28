<style>
  .scroll {
    display: none;
  }

  @media screen and (min-width: 768px) {
    .scroll {
      position: fixed;
      top: 0;
      bottom: 0;
      left: 0;
      display: block;
      overflow-x: hidden;
      overflow-y: auto
    }
  }
</style>
<nav class="navbar-default navbar-side" role="navigation">
  <div class="sidebar-collapse">
    <?php //pr($segment1  = Request::segment());
    $segment1  = Request::segment(1); //admin
    $segment2  = Request::segment(2); //url
    $segment3  = Request::segment(3); //parameters
    $segment4  = Request::segment(4);
    $segment5  = Request::segment(5);
    $userRole = auth()->user()->role_id;
    ?>
    <ul class="nav" id="main-menu">

      <li>
        <a class="{{ (request()->is('admin/dashboard')) ? 'active-menu' : '' }}" href="{{Route('admin.dashboard')}}"><i class="fa fa-dashboard"></i>Dashboard</a>
      </li>


      <!-- @can('SUB_ADMIN_LIST')
      <li>
        <a class="{{ ($segment2=='sub-admin-list') ? 'active-menu' : '' }}" href="{{Route('admin.listSubadmin')}}"><i class="fa fa-user"></i>Sub-Admin Management</a>
      </li>
      @endcan -->
	   @can('USER_LIST')
      <li>
        <a class="{{ (request()->is('admin/user-list') || $segment2=='users') ? 'active-menu' : '' }}" href="{{Route('admin.listUsers')}}"><i class="fa fa-user"></i>User Management</a>
      </li>
      @endcan

      <li>
        <a class="{{ (request()->is('admin/coach-list') || $segment2=='users') ? 'active-menu' : '' }}" href="{{Route('admin.listcoaches')}}"><i class="fa fa-user"></i>Dating coach</a>
      </li>


      {{--
      <li>
        <a class="{{ (request()->is('admin/user-verification-list'))? 'active-menu' : '' }}" href="{{Route('admin.userVerificationList')}}"><i class="fa fa-user"></i>User Verification</a>
      </li>

      <li>
        <a class="{{ request()->is('admin/push-notification') ? 'active-menu' : '' }}" href="{{Route('admin.PushNotification')}}"><i class="fa fa-bell"></i>Notifications</a>
      </li>
      --}}






      <li class="{{ (request()->is('admin/dropdown') || ($segment2=='dropdown' || $segment2=='country-list' || $segment2=='nationality-list' || $segment2=='standout-list')) ? 'active' : '' }}" id="dropdown_li" style="{{ $userRole == 3 ? 'display:none;' : 'display:block;' }}">
        <a href="jawascript:void(0);"><i class="fa fa-sitemap"></i>Dropdown Management<span class="fa arrow"></span></a>
        <ul class="nav nav-second-level collapse" id="dropdown_ul">
      <!--
          @can('COUNTRY_LIST')
          <li>
            <a class="{{ ($segment2=='country-list') ? 'active-menu' : '' }}" href="{{Route('admin.Countrylist')}}">Country List</a>
          </li>
          @endcan
-->
          @can('NATIONALITY_LIST')
          <li>
            <a class="{{ ($segment2=='nationality-list') ? 'active-menu' : '' }}" href="{{Route('admin.Nationalitylist')}}">Nationality List</a>
          </li>
          @endcan

          @can('BODY_TYPE_LIST')
          <li>
            <a class="{{ (request()->is('admin/dropdown/index/body_types')|| request()->is('admin/dropdown/add/body_types') || $segment5=='body_types') ? 'active-menu' : '' }} hide" href="{{ url('admin/dropdown/index/body_types') }}">Body Types List</a>
          </li>
          @endcan

          @can('DRINKING_LIST')
          <li>
            <a class="{{ (request()->is('admin/dropdown/index/drinking')|| request()->is('admin/dropdown/add/drinking') || $segment5=='drinking') ? 'active-menu' : '' }}" href="{{ url('admin/dropdown/index/drinking') }}">Drinking List</a>
          </li>
          @endcan
          @can('SPECIALIZATION_LIST')
          <li>
            <a class="{{ (request()->is('admin/dropdown/index/specializations')|| request()->is('admin/dropdown/add/specializations') || $segment5=='specializations') ? 'active-menu' : '' }}" href="{{ url('admin/dropdown/index/specializations') }}">Specialization List</a>
          </li>
          @endcan

          @can('DIETARY_LIST')
          <li>
            <a class="{{ (request()->is('admin/dropdown/index/dietarys')|| request()->is('admin/dropdown/add/dietarys') || $segment5=='dietarys') ? 'active-menu' : '' }}" href="{{ url('admin/dropdown/index/dietarys') }}">Dietary List</a>
          </li>
          @endcan

          @can('QUESTION_LIST')
          <li>
            <a class="{{ (request()->is('admin/dropdown/index/questions')|| request()->is('admin/dropdown/add/questions') || $segment5=='questions') ? 'active-menu' : '' }}" href="{{ url('admin/dropdown/index/questions') }}">Predefined questions  List</a>
          </li>
          @endcan

          @can('LIFESTYLE_CHOICES_LIST')
          <li>
            <a class="{{ (request()->is('admin/dropdown/index/lifestyle_choices')|| request()->is('admin/dropdown/add/lifestyle_choices') || $segment5=='lifestyle_choices') ? 'active-menu' : '' }}" href="{{ url('admin/dropdown/index/lifestyle_choices') }}">Lifestyle Choices List</a>
          </li>
          @endcan

          @can('LOOKING_FOR_LIST')
          <li>
            <a class="{{ (request()->is('admin/dropdown/index/looking_for') || request()->is('admin/dropdown/add/looking_for') || $segment5=='looking_for') ? 'active-menu' : '' }}" href="{{ url('admin/dropdown/index/looking_for') }}"> Looking For List</a>
          </li>
          @endcan

          @can('RELIGION_LIST')
          <li>
            <a class="{{ (request()->is('admin/dropdown/index/religions')|| request()->is('admin/dropdown/add/religions') || $segment5=='religions') ? 'active-menu' : '' }}" href="{{ url('admin/dropdown/index/religions') }}"> Religions List</a>
          </li>
          @endcan

          @can('WORKOUT_LIST')
          <li>
            <a class="hide {{ (request()->is('admin/dropdown/index/workouts')|| request()->is('admin/dropdown/add/workouts') || $segment5=='workouts') ? 'active-menu' : '' }}" href="{{ url('admin/dropdown/index/workouts') }}"> Workout List</a>
          </li>
          @endcan

          @can('INTEREST_LIST')
          <li>
            <a class="{{ (request()->is('admin/dropdown/interestList')|| request()->is('admin/dropdown/interestAdd') || $segment4=='interestEdit') ? 'active-menu' : '' }}" href="{{ url('admin/dropdown/interestList') }}"> Interest List</a>
          </li>
          @endcan

          <!-- @can('STANDOUT_FEATURE_LIST')
          <li>
            <a class="{{ ($segment2=='standout-list') ? 'active-menu' : '' }}" href="{{Route('admin.Standoutlist')}}">Standout Feature List</a>
          </li>
          @endcan -->

          @can('PARTNER_LIST')
          <li>
            <a class="hide {{ (request()->is('admin/dropdown/index/partner')|| request()->is('admin/dropdown/add/partner') || $segment5=='partner') ? 'active-menu' : '' }}" href="{{ url('admin/dropdown/index/partner') }}"> Partner List</a>
          </li>
          @endcan
          @can('GENDER_LIST')
          <li>
            <a class="{{ (request()->is('admin/dropdown/index/genders')|| request()->is('admin/dropdown/add/genders') || $segment5=='genders') ? 'active-menu' : '' }}" href="{{ url('admin/dropdown/index/genders') }}"> Gender List</a>
          </li>
          @endcan
          @can('ETHNICITY_LIST')
          <li>
            <a class="{{ (request()->is('admin/dropdown/index/ethnicitys')|| request()->is('admin/dropdown/add/ethnicitys') || $segment5=='ethnicitys') ? 'active-menu' : '' }}" href="{{ url('admin/dropdown/index/ethnicitys') }}"> Ethnicity List</a>
          </li>
          @endcan
          @can('LANGUAGE_LIST')
          <li>
            <a class="{{ (request()->is('admin/dropdown/index/languages')|| request()->is('admin/dropdown/add/languages') || $segment5=='languages') ? 'active-menu' : '' }}" href="{{ url('admin/dropdown/index/languages') }}"> Languages List</a>
          </li>
          @endcan
    <!--
          @can('3SOME_FANTASIES_LIST')
          <li>
            <a class="{{ (request()->is('admin/dropdown/index/fantasy')|| request()->is('admin/dropdown/add/fantasy') || $segment5=='fantasy') ? 'active-menu' : '' }}" href="{{ url('admin/dropdown/index/fantasy') }}"> Fantasy List</a>
          </li>
          @endcan
          -->
        </ul>
      </li>


      @can('SUBSCRIPTION_MANAGEMENT_LIST')
      <li>
        <a class="{{ ($segment2=='subscription-plans') ? 'active-menu' : '' }}" href="{{Route('SubscriptionPlan.index')}}"><i class="fa fa-money"></i>Subscription Management</a>
      </li>
      @endcan
      
      @can('COACH_SUBSCRIPTION_LIST')
      <li>
        <a class="{{ (request()->is('admin/coach-subscriptions')) ? 'active-menu' : '' }}" href="{{ route('admin.coachSubscriptions') }}">
          <i class="fa fa-money"></i>Transaction History
        </a>
      </li>
      @endcan
      <!-- @can('GIFT_MANAGEMENT_LIST')
      <li>
        <a class="{{ ($segment2=='gift-manager-list' or $segment2=='gift-purchase-list'  ) ? 'active-menu' : '' }}" href="{{Route('admin.GiftManagerlist')}}"><i class="fa fa-gift"></i>Gift Management</a>

      </li>
      @endcan -->
      <!-- @can('COIN_MANAGEMENT_LIST')
      <li>
        <a class="{{ ($segment2=='coin-manager-list' or $segment2=='coin-purchase-list' ) ? 'active-menu' : '' }}" href="{{Route('admin.CoinManagerlist')}}"><i class="fa fa-money"></i>Coin Pack Management</a>

      </li>
      @endcan -->
      @can('REPORT_MANAGEMENT_LIST')
      <li>
        <a class="{{ ($segment2=='report-manager-list' or $segment2=='report-manager-view' ) ? 'active-menu' : '' }}" href="{{Route('admin.ReportManagerlist')}}"><i class="fa fa-file"></i>Complaints Management</a>

      </li>
      @endcan

      <!--
      @can('PAYMENT_MANAGEMENT_LIST')
      <li>
        <a class="{{ ($segment2=='payments') ? 'active-menu' : '' }}" href="{{Route('Payments.index')}}"><i class="fa fa-money"></i> Payment Management</a>
      </li>
      @endcan
    -->



      {{--
      <li>
        <a class="{{ ($segment2=='reports') ? 'active-menu' : '' }}" href="{{Route('Reports.index')}}"><i class="fa fa-flag"></i> Reports</a>
      </li>
      --}}





      @can('SUPPORT_MANAGEMENT_LIST')
      <li>
        <a class="{{ ($segment2=='support-list') ? 'active-menu' : '' }}" href="{{Route('admin.Supportlist')}}"><i class="fa fa-ticket"></i>Support Management</a>
      </li>
      @endcan

	    <li class="{{ ($segment2=='cms-manager' || $segment2=='email-manager') ? 'active' : '' }} {{ ($segment2=='cms-manager' || $segment2=='email-manager') ? 'active' : 'collapsed' }}" id="cms_li" style="{{ $userRole == 3 ? 'display:none;' : 'display:block;' }}">
        <a href="javascript:void(0);"><i class="fa fa-desktop"></i>System Management<span class="fa arrow"></span></a>

        <ul class="nav nav-second-level {{ ($segment2=='cms-manager' || $segment2=='email-manager' || $segment2=='faq-list') ? 'collapse in' : 'collapse' }}" id="cms_ul">
            @can('EMAIL_TEMPLATE_MANGER_LIST')
            <li>
                <a href="{{Route('EmailTemplate.index')}}" class="{{ (Request::routeIs('EmailTemplate.add') || Request::routeIs('EmailTemplate.index') || Request::routeIs('EmailTemplate.edit')) ? 'active-menu' : '' }}">
                    Email Template Manager
                </a>
            </li>
            @endcan

            @can('CMS_MANGER_LIST')
            <li>
                <a href="{{Route('Cms.index')}}" class="{{ ($segment2=='cms-manager') ? 'active-menu' : '' }}">
                    CMS Manager
                </a>
            </li>
            @endcan

            @can('FAQ_LIST')
            <li>
                <a href="{{Route('admin.faq.index')}}" class="{{ ($segment2=='faq-list') ? 'active-menu' : '' }}">
                    FAQ / Privacy Policy Manager
                </a>
            </li>
            @endcan
        </ul>
    </li>

		  <li class="{{ ($segment2=='push-notification' || $segment2=='list-notification') ? 'active' : '' }}" id="notification_li" style="{{ $userRole == 3 ? 'display:none;' : 'display:block;' }}">
        <a href="jawascript:void(0);"><i class="fa fa-desktop"></i>Notifications Management<span class="fa arrow"></span></a>
        <ul class="nav nav-second-level collapse" id="notification_ul">
          @can('NOTIFICATION_SEND')
          <li>
            <a href="{{Route('admin.PushNotification')}}" class="{{ ($segment2=='push-notification') ? 'active-menu' : '' }}">
              Send Notification
            </a>
          </li>
          @endcan
          @can('NOTIFICATION_LIST')
          <li>
            <a href="{{Route('admin.ListNotification')}}" class="{{ ($segment2=='list-notification') ? 'active-menu' : '' }}">
              My Notifications
            </a>
          </li>
          @endcan
        </ul>
      </li>

      @can('SETTING_MANAGEMENT_LIST')
      <li>
        <a class="{{ ($segment2=='settings') ? 'active-menu' : '' }}" href="{{Route('Settings.index')}}"><i class="fa fa-money"></i>Settings Management</a>
      </li>
      @endcan
    </ul>
  </div>
</nav>

<script>
  var dropdown_li_count = $("#dropdown_ul li").length;
  var cms_li_count = $("#cms_ul li").length;
  var notification_li_count = $("#notification_ul li").length;

  if (dropdown_li_count > 0) {
    $("#dropdown_li").css("display", "block");
  }
  if (cms_li_count > 0) {
    $("#cms_li").css("display", "block");
  }
  if (notification_li_count > 0) {
    $("#notification_li").css("display", "block");
  }
</script>
