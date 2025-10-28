@extends('frontend.default_layout')
@section('content')

    <div class="titleWrapper">
    <h1 class="terms_heading"><?php echo  $pageTitle; ?></h1>
    </div>
    <section class="terms_section">
  <div class="container">
    
    <div class="terms_content">
<?php echo  $data->body; ?>
    </div>
  </div>
</section>
  @endsection