
@extends('frontend.default_layout')
@section('content')

<div class="main_banner">
        <div class="container">
           

            <section class="banner_Section">
                <div class="banner_content">
                    <a href="#" class="find_btn">
                        <img src="{{ url('/frontend/img/Line.svg') }}" alt="line" />
                        <span>Find Your Match Now!</span>
                    </a>
                    <div class="main-heading">
                        <h1>Find <strong>Your Soulmate</strong> with Our Dating App</h1>
                        <p>Our dating app is designed to bring people together in the most authentic way possible—by
                            focusing on what truly matters: shared values, deep compatibility or a lifelong partner</p>
                    </div>
                    <div class="app_store">
                        <span>Download Our app!</span>
                        <div class="app_img">
                            <a href="#"><img alt="" src="{{ url('/frontend/img/apple-store.svg') }}" /></a>
                            <a href="#"><img alt= "" src="{{ url('/frontend/img/google-store.svg') }}" /></a>
                        </div>
                    </div>
                    <div class="active_user_box">
                    <ul class="user_list">
                        <li><img src="{{ url('/frontend/img/user1.svg') }}" alt="user"/></li>
                        <li><img src="{{ url('/frontend/img/user2.svg') }}" alt="user"/></li>
                        <li><img src="{{ url('/frontend/img/user3.svg') }}" alt="user"/></li>
                        <li><img src="{{ url('/frontend/img/user4.svg') }}" alt="user"/></li>
                    </ul>
                    <div class="user_content">
                        <span>5M+</span>
                        <h6>Active Uers</h6>
                    </div>
                </div>
                </div>
                
                <div class="bannerImg">
                    <img src="{{ url('/frontend/img/bannerImg.png') }}" alt="banner" />
                </div>
            </section>
        </div>
</div>

    <section class="app_work" id="app_work">
        <div class="container">
            <h2 class="section_heading">How App <strong>Works?</strong></h2>
            <div class="app_section row">
                <div class="col-md-4">
                    <div class="app_box download_app">
                        <div class="app_img">
                            <img src="{{ url('/frontend/img/appImg1.svg') }}" alt="appimg" />
                        </div>
                        <a href="" class="download_app_link">Download The APP</a>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="app_box sign_up">
                        <div class="app_img">
                            <img src="{{ url('/frontend/img/appImg2.svg') }}" alt="appimg" />
                        </div>
                        <a href="" class="download_app_link">Download The APP</a>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="app_box download_app">
                        <div class="app_img">
                            <img src="{{ url('/frontend/img/appImg3.svg') }}" alt="appimg" />
                        </div>
                        <a href="" class="download_app_link">Download The APP</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="feature_Section" id="feature_Section">
        <div class="container">
            <div class="feature_box">
                <div class="feature_heading">
                    <h2 class="section_heading">Key Features of <strong>Our App</strong></h2>
                </div>
                <div class="feature_block">
                    <div class="feature_content">
                        <ul class="feature_list">
                            <li>
                                <h3>Profile Discovery</h3>
                                <p>Get personalized matches based on your interests, lifestyle, and values.</p>
                            </li>
                            <li>
                                <h3>Connections & Friendships</h3>
                                <p>Not just for dating—opt-in to find like-minded people for friendship and meaningful
                                    conversation.</p>
                            </li>
                            <li>
                                <h3>Messaging & Chat</h3>
                                <p>Chat in real-time with your connections with rich messaging features like emojis,
                                    GIFs, and voice notes.</p>
                            </li>
                            <li>
                                <h3>Virtual Meetups</h3>
                                <p>Scheduled virtual dates set up a time to meet virtually and get reminders so you
                                    never miss a date.</p>
                            </li>
                            <li>
                                <h3>Privacy & Safety</h3>
                                <p>Verified Profiles ensure authenticity with user verification through photos and
                                    social media.</p>
                            </li>
                            <li>
                                <h3>Personalization & Control</h3>
                                <p>Stay in the loop or unplug when you need to - Control your alerts your way.</p>
                            </li>
                        </ul>
                    </div>
                    <div class="feature_img">
                        <img src="{{ url('/frontend/img/feature_img.svg') }}" alt="feature" />
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="faq_section">
        <div class="container">
            <div class="faq_box">
                <div class="faq_img">
                    <h2 class="section_heading text-start">Frequently Asked <br> <strong>Questions</strong></h2>
                    <span class="faqImg">
                        <img src="{{ url('/frontend/img/faqImg.svg') }}" alt="faq" />
                    </span>
                </div>
                <div class="faq_content">
                    <div class="accordion accordion-flush" id="accordionFlushExample">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#flush-collapseOne" aria-expanded="false"
                                    aria-controls="flush-collapseOne">
                                    Is the app free to use?

                                </button>
                                <div id="flush-collapseOne" class="accordion-collapse collapse"
                                    data-bs-parent="#accordionFlushExample">
                                    <div class="accordion-body">Yes! You can explore profiles, send connection requests,
                                        and chat with matches all for free. We also offer premium features to enhance
                                        your experience, but they’re totally optional.</div>
                                </div>
                            </h2>

                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#flush-collapseTwo" aria-expanded="false"
                                    aria-controls="flush-collapseTwo">
                                    How do I create a profile?
                                </button>
                            </h2>
                            <div id="flush-collapseTwo" class="accordion-collapse collapse"
                                data-bs-parent="#accordionFlushExample">
                                <div class="accordion-body">Yes! You can explore profiles, send connection requests,
                                    and chat with matches all for free. We also offer premium features to enhance
                                    your experience, but they’re totally optional.</div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#flush-collapseThree" aria-expanded="false"
                                    aria-controls="flush-collapseThree">
                                    Is video calling option available?
                                </button>
                            </h2>
                            <div id="flush-collapseThree" class="accordion-collapse collapse"
                                data-bs-parent="#accordionFlushExample">
                                <div class="accordion-body">Yes! You can explore profiles, send connection requests,
                                    and chat with matches all for free. We also offer premium features to enhance
                                    your experience, but they’re totally optional.</div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#flush-collapsefour" aria-expanded="false"
                                    aria-controls="flush-collapsefour">
                                    Can I block or report someone?
                                </button>
                            </h2>
                            <div id="flush-collapsefour" class="accordion-collapse collapse"
                                data-bs-parent="#accordionFlushExample">
                                <div class="accordion-body">Yes! You can explore profiles, send connection requests,
                                    and chat with matches all for free. We also offer premium features to enhance
                                    your experience, but they’re totally optional.</div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#flush-collapsefive" aria-expanded="false"
                                    aria-controls="flush-collapsefive">
                                    What makes your app different from others?
                                </button>
                            </h2>
                            <div id="flush-collapsefive" class="accordion-collapse collapse"
                                data-bs-parent="#accordionFlushExample">
                                <div class="accordion-body">Yes! You can explore profiles, send connection requests,
                                    and chat with matches all for free. We also offer premium features to enhance
                                    your experience, but they’re totally optional.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="meet_section" id="meet_section">
        <div class="container">
            <h2>Ready to Meet Someone Special?</h2>
            <div class="dating_App">
                <div class="dating_content">
                    <span>Your Destination for Affordable and Awesome Dating Experience with Like Minded People </span>
                    <h2>Download the App Now!</h2>
                    <p>Our dating app is designed to bring people together in the most authentic way possible - By
                        focusing on what truly matters: shared values, deep compatibility for a lifelong partner</p>
                    <div class="app_img">
                        <a href="#"><img src="{{ url('/frontend/img/apple-store.svg') }}" /></a>
                        <a href="#"><img src="{{ url('/frontend/img/google-store.svg') }}" /></a>
                    </div>
                </div>
            </div>

        </div>
    </section>
    
@endsection