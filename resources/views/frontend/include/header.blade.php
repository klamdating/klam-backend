<header>
    <div class="">
            <nav class="navbar navbar-expand-lg">
                <a class="navbar-brand" href="{{ url("/")}}"><img src="{{ url('/frontend/img/logo.svg') }}" alt="logo" /></a>
                
                <div class="offcanvas  offcanvas-start" id="offcanvasExample" aria-labelledby="offcanvasExampleLabel">
                        <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" aria-label="Close"></button>

                    <ul class="navbar-nav  mb-2 mb-lg-0">
                        <li class="nav-item"> <a class="nav-link active" aria-current="page" href="{{ url("/")}}">Home</a> </li>
                        <li class="nav-item"> <a class="nav-link" aria-current="page" href="{{ url('/') }}#feature_Section">About Us</a>
                        </li>
                        <li class="nav-item"> <a class="nav-link" aria-current="page" href="{{ url('/') }}#app_work">How it
                                Works</a> </li>
                        <li class="nav-item"> <a class="nav-link" aria-current="page"
                                href="{{ url('/') }}#feature_Section">Features</a> </li>
                    </ul>
                </div>
                <div class="">
                    <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#offcanvasExample" aria-controls="offcanvasExample"
                    aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"><img src="{{ url('/frontend/img/hamburger.png') }}" alt="hamburger" /></span>
                </button>
                    <a href="#meet_section" class="themeBlueButton">Get the App</a></div>
            </nav>
            </div>
</header>