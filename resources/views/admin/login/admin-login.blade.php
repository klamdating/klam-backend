@extends('admin.layouts.admin-login')

@section('content')
<link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet">


<style>
 
  .captureUI p {
    padding-top: 0; 
    font-family: "Pacifico", cursive;
  font-weight: 400;
  font-style: normal;
  font-size:28px;
  margin:15px 0;
}
.captureUI input {
    width: 100%;
    padding: 7px;
    border: 1px solid #ddd;
    border-radius: 5px;
    margin-bottom: 6px;
}
.captureUI {
    padding: 10px;
    background: #eee;
    border-radius: 10px;
}
  </style>

<div class="panel-heading">

      <div class="card-title">

          <div class="title">Login</div>

      </div>

  </div>

<div class="panel-body">

  {!! Form::open(['id' => 'loginForm','class' => 'pwdForm','role' => 'form','url' => 'admin/admin-login','autocomplete'=>'off']) !!}

    <div class="form-group has-feedback">

      <input id="username" type="email"  maxlength="30"  class="form-control @error('username') is-invalid @enderror" name="username" autocomplete="username" placeholder="Email" value="{{ isset($_COOKIE['admin_email']) ? $_COOKIE['admin_email'] : '' }} " required>

      @if ($errors->has('username'))

        <span class="invalid-feedback login-error-font-size" role="alert">

          <strong>{{ $errors->first('username') }}</strong>

        </span>

      @endif

      <span class="glyphicon glyphicon-envelope form-control-feedback"></span>

    </div>

    <div class="form-group has-feedback captureUI">
          <!-- <label>CAPTCHA*</label> -->
          <p id="captcha-text" class="pt-0">{{ session('captcha.code', 'ABC123') }}</p>
          <input type="text" name="captcha" required class="form-control @error('captcha') is-invalid @enderror">
          <button type="button" onclick="refreshCaptcha()">🔄 Refresh</button>
       </div>

        <span class="invalid-feedback login-error-font-size" role="alert">

          <strong>{{ $errors->first('captcha') }}</strong>

        </span>
    <div class="form-group has-feedback">

      <input id="password" type="password" required class="form-control @error('password') is-invalid @enderror" name="password" autocomplete="current-password" placeholder="Password" value="{{ isset($_COOKIE['admin_password']) ? $_COOKIE['admin_password'] : '' }}">

      

	  @if ($errors->has('password'))

        <span class="invalid-feedback login-error-font-size" role="alert">

          <strong>{{ $errors->first('password') }}</strong>

        </span>

      @endif  

	 

	    <i class="fa fa-eye-slash form-control-feedback eye-icon-fa" id="togglePassword"></i>



      <script>
    function refreshCaptcha() {
        fetch("{{ url('/generate-captcha') }}")
            .then(response => response.json())
            .then(data => {
                document.getElementById('captcha-text').textContent = data.captcha;
            });
    }
</script>

		<script>

		

			$(function() {	

				$("#loginForm").validate(

					{

						rules: {

							'username': {						

								maxlength: 30

							},

							'password': {

								required: true,

								rule_password: true,

								maxlength: 30

							},

							

						},

						messages: {

							'join[email]': "Please enter a valid email address.",

							'firstName': "Please type your first name.",

							'lastName': "Please type your last name."

						},

						highlight:function(element, errorClass, validClass) {

							//$('.invalid-feedback').hide();

						}

					}

				)

			});

	

			const togglePassword = document

				.querySelector('#togglePassword');

			const password = document.querySelector('#password');

			togglePassword.addEventListener('click', () => {

				// Toggle the type attribute using

				// getAttribure() method

				const type = password

					.getAttribute('type') === 'password' ?

					'text' : 'password';

				const cls = password

					.getAttribute('type') === 'password' ?

					'fa-eye' : 'fa-eye-slash';

				password.setAttribute('type', type);

				// Toggle the eye and bi-eye icon

				document.getElementById("togglePassword").classList.remove('fa-eye-slash');

				document.getElementById("togglePassword").classList.remove('fa-eye');

				document.getElementById("togglePassword").classList.add(cls);

			});

		</script>

	

    </div>

    <div class="row">


      <!-- <div class="col-xs-12 form-group">

        <script src='https://www.google.com/recaptcha/api.js'></script>

        

        @if(Config::get('constants.GOOGLE_RECAPTCHA_KEY'))

             <div class="g-recaptcha" data-sitekey="{{Config::get('constants.GOOGLE_RECAPTCHA_KEY')}}">

             </div>

        @endif

        @if($errors->has('g-recaptcha-response'))

            <span class="invalid-feedback login-error-font-size">

                <strong>{{ $errors->first('g-recaptcha-response') }}</strong>

            </span>

        @endif

      </div> -->

      <div class="col-xs-8">

        <div class="checkbox icheck">

          <div class="input checkbox">

              <label for="remember">

                 <input type="checkbox" name="remember" value="" {{ isset($_COOKIE['admin_email']) ? 'checked' : '' }}>Remember Me

              </label>

          </div> 

        </div>

      </div>

      <!-- /.col -->

      <div class="col-xs-4 form-group">

        <input type="submit" class="btn btn-primary btn-block btn-flat" value="{{ __('Login') }}">

      </div>

      <!-- /.col -->



    </div>

  {!! Form::close() !!}

  <a href="{{ route('forgotpassword') }}">I forgot my password</a><br>

</div>

@endsection