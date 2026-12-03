@extends('layouts.app')
@section('title', \App\Support\Cms::meta('home', 'title', 'Welcome to Churpaw'))
@section('description', \App\Support\Cms::meta('home', 'description', 'Premium natural Himalayan yak-milk dog chews and pet essentials from Churpaw.'))
@section('body', 'home')
@section('content')
<main id="main">
<section class="hero" aria-roledescription="carousel" aria-label="Featured">
  @forelse($slides as $slide)
  <div class="slide @if($loop->first) on @endif"><div class="s-bg"><img src="{{ asset($slide->image) }}" alt="" data-ph="{{ $slide->title }}" @if($loop->first) loading="eager" @endif></div><div class="s-in"><h1>{{ $slide->title }}</h1>@if($slide->text)<p>{{ $slide->text }}</p>@endif @if($slide->buttonHref() && $slide->button_label)<a class="btn" href="{{ $slide->buttonHref() }}">{{ $slide->button_label }}</a>@endif</div></div>
  @empty
  <div class="slide on"><div class="s-bg"><img src="{{ asset('img/hero-1.svg') }}" alt="" data-ph="Welcome to Churpaw" loading="eager"></div><div class="s-in"><h1>Welcome to Churpaw</h1><p>Discover premium pet products designed to keep your furry family happy.</p><a class="btn" href="{{ route('shop') }}">Shop Now</a></div></div>
  @endforelse
  <button class="round hero-arrow l" data-hero="-1" aria-label="Previous slide"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button><button class="round hero-arrow r" data-hero="1" aria-label="Next slide"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button>
  <div class="dots" role="tablist"></div>
  <x-cms.manage :href="route('admin.slides.index')" label="Edit hero slides" />
</section>

<x-cms.section key="home.press" label="Press logos">
<section class="press" aria-label="As featured in"><div class="wrap"><x-cms.t key="home.press.1">VOGUE</x-cms.t><x-cms.t key="home.press.2">BAZAAR</x-cms.t><x-cms.t key="home.press.3">dwell</x-cms.t></div></section>
</x-cms.section>

<x-cms.section key="home.story" label="Our story">
<section class="section white"><div class="wrap split">
  <div class="collage"><div class="c1"><x-cms.img key="home.story.image1" src="img/story-1.jpg" alt="Pet portrait" data-ph="Story photo 1" /></div><div class="c2"><x-cms.img key="home.story.image2" src="img/story-2.jpg" alt="Dog in blanket" data-ph="Story photo 2" /></div></div>
  <div><p class="eyebrow"><x-cms.t key="home.story.eyebrow">OUR STORY</x-cms.t><i></i></p><x-cms.t key="home.story.title" tag="h2">Crafted with Love for Your Furry Friends</x-cms.t>
    <x-cms.t key="home.story.text" tag="p" type="inline">At Churpaw we believe every pet deserves comfort, care and a little luxury. Our products are designed with veterinarians and made to last.</x-cms.t>
    <div class="cta-row"><x-cms.link key="home.story.cta1" :href="route('about')" class="btn">Discover Our Story</x-cms.link><x-cms.link key="home.story.cta2" :href="route('about')" class="btn btn-ghost">Watch Story</x-cms.link></div></div>
</div></section>
</x-cms.section>

<x-cms.section key="home.why" label="Why choose us">
<section class="section white" id="why"><div class="wrap center">
  <p class="eyebrow c"><x-cms.t key="home.why.eyebrow">WHY CHOOSE US</x-cms.t><i></i></p>
  <x-cms.t key="home.why.title" tag="h2">Why Choose Churpaw?</x-cms.t><x-cms.t key="home.why.sub" tag="p" class="sub" type="inline">We create thoughtful, high-quality essentials that keep tails wagging — and hearts full.</x-cms.t>
  <div class="cards3">
    <article class="feat"><span class="ico"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="7" cy="10" r="2"/><circle cx="12" cy="7" r="2"/><circle cx="17" cy="10" r="2"/><path d="M12 12c-3 0-5 3-5 5 0 2 2 2 5 1 3 1 5 1 5-1 0-2-2-5-5-5z"/></svg></span><div><x-cms.t key="home.why.1.title" tag="h3">Premium Quality</x-cms.t><x-cms.t key="home.why.1.text" tag="p" type="inline">Only the finest materials and craftsmanship for your beloved pets.</x-cms.t></div></article>
    <article class="feat"><span class="ico"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.5A4 4 0 0 1 19 10c0 5.500-7 10-7 10z"/></svg></span><div><x-cms.t key="home.why.2.title" tag="h3">Expert Care</x-cms.t><x-cms.t key="home.why.2.text" tag="p" type="inline">Designed by veterinarians and pet care specialists.</x-cms.t></div></article>
    <article class="feat"><span class="ico"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg></span><div><x-cms.t key="home.why.3.title" tag="h3">Trusted Brand</x-cms.t><x-cms.t key="home.why.3.text" tag="p" type="inline">Thousands of happy pet parents trust our products worldwide.</x-cms.t></div></article>
  </div></div></section>
</x-cms.section>

@if($featuredCategories->isNotEmpty() || \App\Support\Cms::editing())
<x-cms.section key="home.cats" label="Featured categories">
<section class="section tint"><div class="wrap center">
  <p class="eyebrow c"><x-cms.t key="home.cats.eyebrow">TAILOR YOUR PET EXPERIENCE</x-cms.t><i></i></p><x-cms.t key="home.cats.title" tag="h2">Tailor Your Pet Experience</x-cms.t><x-cms.t key="home.cats.sub" tag="p" class="sub" type="inline">Browse our most-loved categories.</x-cms.t>
  <div class="cats3">
    @foreach($featuredCategories as $c)
    <a class="cat" href="{{ $c->shopUrl() }}"><img src="{{ asset($c->image ?: 'img/product-placeholder.jpg') }}" alt="{{ $c->name }}" data-ph="{{ $c->name }}" loading="lazy"><div><h3>{{ $c->name }}</h3><x-cms.t key="home.cats.cta" class="link">Shop Now</x-cms.t></div></a>
    @endforeach
  </div>
  @if(\App\Support\Cms::editing())<x-cms.manage :href="route('admin.categories.index')" :label="$featuredCategories->isEmpty() ? 'No featured categories yet: this block is hidden on the website. Add some' : 'Choose which categories appear here'" />@endif
  </div></section>
</x-cms.section>
@endif

<x-cms.section key="home.featured" label="Featured products">
<section class="section"><div class="wrap">
  <div class="row-head"><div><x-cms.t key="home.featured.title" tag="h2">Featured Products</x-cms.t></div><div class="arrows"><button class="round" data-scroll="#f-track" data-dir="-1" aria-label="Previous"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button><button class="round" data-scroll="#f-track" data-dir="1" aria-label="Next"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button></div></div>
  <div class="track prods" id="f-track">
@foreach($featured as $product)<x-product-card :product="$product" />
@endforeach</div>
  <x-cms.manage :href="route('admin.products.index')" label="Choose featured products" />
</div></section>
</x-cms.section>

<x-cms.section key="home.testimonials" label="Testimonials">
<section class="section" id="testimonials"><div class="wrap">
  <div class="row-head"><div><p class="eyebrow"><x-cms.t key="home.testimonials.eyebrow">TESTIMONIALS</x-cms.t><i></i></p><x-cms.t key="home.testimonials.title" tag="h2" class="caps">Customer Feedbacks About Us</x-cms.t><x-cms.t key="home.testimonials.sub" tag="p" class="muted">Happy Customers!</x-cms.t></div>
    <div class="arrows"><button class="round" data-scroll="#t-track" data-dir="-1" aria-label="Previous"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button><button class="round" data-scroll="#t-track" data-dir="1" aria-label="Next"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button></div></div>
  <div class="track" id="t-track">
    <article class="tcard"><div class="av"><x-cms.img key="home.testimonials.1.image" src="img/testimonial-sarah.jpg" alt="Sarah Johnson" data-ph="Sarah" /></div><div><x-cms.t key="home.testimonials.1.name" tag="h3">Sarah Johnson</x-cms.t><x-cms.t key="home.testimonials.1.role" tag="p" class="muted">Dog Mom</x-cms.t><div class="stars" aria-label="5 stars"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg></div><x-cms.t key="home.testimonials.1.text" tag="p" type="inline">Churpaw has completely transformed how I shop for my golden retriever. The quality of their products is unmatched!</x-cms.t></div></article>
    <article class="tcard"><div class="av"><x-cms.img key="home.testimonials.2.image" src="img/testimonial-michael.jpg" alt="Michael Chen" data-ph="Michael" /></div><div><x-cms.t key="home.testimonials.2.name" tag="h3">Michael Chen</x-cms.t><x-cms.t key="home.testimonials.2.role" tag="p" class="muted">Cat Owner</x-cms.t><div class="stars" aria-label="5 stars"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg></div><x-cms.t key="home.testimonials.2.text" tag="p" type="inline">Amazing customer service and premium products. My cats are pampered with their new accessories. Worth every penny!</x-cms.t></div></article>
  </div></div></section>
</x-cms.section>

<x-cms.section key="home.mission" label="Mission banner">
<section class="mission" ><div class="m-bg"><x-cms.img key="home.mission.image" src="img/mission.jpg" data-ph="Mission background" /></div><div class="wrap center">
  <p class="eyebrow c"><x-cms.t key="home.mission.eyebrow">OUR MISSION</x-cms.t><i></i></p><x-cms.t key="home.mission.title" tag="h2">Made with &amp; Purpose</x-cms.t><x-cms.t key="home.mission.text" tag="p" type="inline">Every Churpaw product is ethically crafted for pets &amp; planet.</x-cms.t>
  <x-cms.link key="home.mission.cta" :href="route('about').'#mission'" class="btn">Learn About Our Ethics<x-slot:icon> <svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg></x-slot:icon></x-cms.link></div></section>
</x-cms.section>

@if($petTypes->isNotEmpty() || \App\Support\Cms::editing())
<x-cms.section key="home.pets" label="Shop by pets">
<section class="section white"><div class="wrap center">
  <p class="eyebrow c"><x-cms.t key="home.pets.eyebrow">SHOP BY PETS</x-cms.t><i></i></p><x-cms.t key="home.pets.title" tag="h2">Shop By Pets</x-cms.t><x-cms.t key="home.pets.sub" tag="p" class="sub" type="inline">We offer a thoughtful range of products for every kind of pet.</x-cms.t>
  <div class="pets">
    @foreach($petTypes as $c)
    <a href="{{ $c->shopUrl() }}"><span class="circle"><img src="{{ asset($c->image ?: 'img/product-placeholder.jpg') }}" alt="{{ $c->name }}" data-ph="{{ $c->name }}" loading="lazy"></span><h3>{{ $c->name }}</h3></a>
    @endforeach
  </div>
  @if(\App\Support\Cms::editing())<x-cms.manage :href="route('admin.categories.index', ['type' => 'pet'])" :label="$petTypes->isEmpty() ? 'No pet types yet: this block is hidden on the website. Add some' : 'Manage pet types'" />@endif
  </div></section>
</x-cms.section>
@endif

@if($saleShown || \App\Support\Cms::editing())
<x-cms.section key="home.sale" label="Sale countdown">
<section class="sale"><div class="s-bg"><x-cms.img key="home.sale.image" src="img/sale-bg.jpg" data-ph="Sale background" /></div><div class="wrap">
  <x-cms.t key="home.sale.pill" class="pill dark">LIMITED TIME</x-cms.t><x-cms.t key="home.sale.title" tag="h2">Don't Sleep On This Sale!</x-cms.t>
  <p class="sale-upto"><x-cms.t key="home.sale.upto">SAVE UP TO</x-cms.t> <b>{{ $saleMax }}%</b>@if($saleShown)<small>{{ $sale->name }}</small>@endif</p>
  <div class="count-dn" id="countdown" data-end="{{ $saleShown ? $sale->ends_at->toIso8601String() : now()->addDays(7)->toIso8601String() }}" aria-live="off"><div><b data-cd="d">00</b><x-cms.t key="home.sale.days" tag="small">Days</x-cms.t></div><div><b data-cd="h">00</b><x-cms.t key="home.sale.hours" tag="small">Hours</x-cms.t></div><div><b data-cd="m">00</b><x-cms.t key="home.sale.min" tag="small">Min</x-cms.t></div><div><b data-cd="s">00</b><x-cms.t key="home.sale.sec" tag="small">Sec</x-cms.t></div></div>
  <div class="track prods sale-prods">@foreach($saleShown ? $saleProducts : $featured->take(4) as $product)<x-product-card :product="$product" :plain="true" />@endforeach</div>
  <a class="btn" href="{{ $saleUrl }}"><x-cms.t key="home.sale.cta">SHOP NOW</x-cms.t></a>
  @if(! $saleShown && \App\Support\Cms::editing())<x-cms.manage :href="route('admin.sales.create')" label="No live sale: this block is hidden on the website. Create a sale" />@endif</div></section>
</x-cms.section>
@endif

<x-cms.section key="home.quality" label="Quality and care">
<section class="section"><div class="wrap split">
  <div class="rounded"><x-cms.img key="home.quality.image" src="img/quality.jpg" alt="Crafted with care" data-ph="Crafted with Care" /></div>
  <div><p class="eyebrow"><x-cms.t key="home.quality.eyebrow">QUALITY &amp; CARE</x-cms.t><i></i></p><x-cms.t key="home.quality.title" tag="h2">Crafted with Care</x-cms.t><x-cms.t key="home.quality.text" tag="p" type="inline">Every detail is considered, from the materials we choose to the stitching that holds it together.</x-cms.t><x-cms.link key="home.quality.cta" :href="route('about')" class="btn">Learn More</x-cms.link></div>
</div></section>
</x-cms.section>

@include('partials.certs', ['page' => 'home'])

<x-cms.section key="home.blog" label="Latest stories">
<section class="section white"><div class="wrap">
  <div class="center"><p class="eyebrow c"><x-cms.t key="home.blog.eyebrow">FROM OUR BLOG</x-cms.t><i></i></p><x-cms.t key="home.blog.title" tag="h2">Latest Stories</x-cms.t></div>
  <div class="posts">@foreach($posts as $post)<article class="post"><a class="rounded" href="{{ route('blog.show', $post) }}" tabindex="-1" aria-hidden="true"><img src="{{ asset($post->image) }}" alt="" data-ph="{{ $post->title }}" loading="lazy"></a><p class="muted small">{{ $post->published_at->format('M j, Y') }}</p><h3><a href="{{ route('blog.show', $post) }}">{{ $post->title }}</a></h3><a class="link" href="{{ route('blog.show', $post) }}">Read more</a></article>@endforeach</div>
  <div class="center"><x-cms.link key="home.blog.cta" :href="route('blog.index')" class="btn btn-ghost dark">View All Posts</x-cms.link></div>
  <x-cms.manage :href="route('admin.posts.index')" label="Write or edit posts" /></div></section>
</x-cms.section>

@if($saleShown || \App\Support\Cms::editing())
<x-cms.section key="home.offer" label="Offer banner">
<section class="offer"><div class="marquee flat" aria-hidden="true"><div>@for($i = 0; $i < 6; $i++)<x-cms.t key="home.offer.m1">FREE SHIPPING ON ORDERS OVER $50</x-cms.t><x-cms.t key="home.offer.m2">100% SATISFACTION GUARANTEE</x-cms.t><x-cms.t key="home.offer.m3">SAVE UP TO {{ $saleMax }}% OFF</x-cms.t>@endfor</div></div>
  <div class="wrap center"><x-cms.t key="home.offer.pill" class="pill">LIMITED OFFER</x-cms.t><h2><x-cms.t key="home.offer.upto">SAVE UP TO</x-cms.t> {{ $saleMax }}%</h2><x-cms.link key="home.offer.cta" :href="$saleUrl" class="btn">SHOP NOW</x-cms.link></div></section>
</x-cms.section>
@endif

<x-cms.section key="home.insta" label="Instagram strip">
<section class="insta"><div class="wrap"><div class="ig-grid"><a href="#" aria-label="Instagram photo 1"><x-cms.img key="home.insta.1" src="img/insta-1.jpg" alt="Instagram photo 1" data-ph="Instagram 1" /></a><a href="#" aria-label="Instagram photo 2"><x-cms.img key="home.insta.2" src="img/insta-2.jpg" alt="Instagram photo 2" data-ph="Instagram 2" /></a><a href="#" aria-label="Instagram photo 3"><x-cms.img key="home.insta.3" src="img/insta-3.jpg" alt="Instagram photo 3" data-ph="Instagram 3" /></a><a href="#" aria-label="Instagram photo 4"><x-cms.img key="home.insta.4" src="img/insta-4.jpg" alt="Instagram photo 4" data-ph="Instagram 4" /></a><a href="#" aria-label="Instagram photo 5"><x-cms.img key="home.insta.5" src="img/insta-5.jpg" alt="Instagram photo 5" data-ph="Instagram 5" /></a><a href="#" aria-label="Instagram photo 6"><x-cms.img key="home.insta.6" src="img/insta-6.jpg" alt="Instagram photo 6" data-ph="Instagram 6" /></a></div>
  <p class="center"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="5"/><circle cx="12" cy="12" r="4"/></svg> <x-cms.t key="home.insta.handle" tag="b">@@PAWS</x-cms.t> · <x-cms.t key="home.insta.text">FOLLOW US ON INSTAGRAM</x-cms.t></p></div></section>
</x-cms.section>

<x-cms.section key="home.packages" label="Packages">
<section class="section"><div class="wrap center">
  <p class="eyebrow c"><x-cms.t key="home.packages.eyebrow">OUR PACKAGES</x-cms.t><i></i></p><x-cms.t key="home.packages.title" tag="h2">Comprehensive Care For Every Pet</x-cms.t>
  <div class="pkgs">
    <article class="pkg"><x-cms.t key="home.packages.1.name" tag="h3">Essential Bath &amp; Brush</x-cms.t><x-cms.t key="home.packages.1.time" tag="p" class="muted">45 mins</x-cms.t><x-cms.t key="home.packages.1.price" tag="p" class="big">$35</x-cms.t><x-cms.link key="home.packages.1.cta" :href="route('contact')" class="btn btn-block">Book Appointment</x-cms.link></article>
    <article class="pkg best"><x-cms.t key="home.packages.2.badge" class="pill">MOST POPULAR</x-cms.t><x-cms.t key="home.packages.2.name" tag="h3">Full Spa &amp; Styling</x-cms.t><x-cms.t key="home.packages.2.time" tag="p" class="muted">75 mins</x-cms.t><x-cms.t key="home.packages.2.price" tag="p" class="big">$65</x-cms.t><x-cms.link key="home.packages.2.cta" :href="route('contact')" class="btn btn-block">Book Appointment</x-cms.link></article>
    <article class="pkg"><x-cms.t key="home.packages.3.name" tag="h3">VIP Wellness &amp; Dental</x-cms.t><x-cms.t key="home.packages.3.time" tag="p" class="muted">90 mins</x-cms.t><x-cms.t key="home.packages.3.price" tag="p" class="big">$95</x-cms.t><x-cms.link key="home.packages.3.cta" :href="route('contact')" class="btn btn-block">Book Appointment</x-cms.link></article>
  </div></div></section>
</x-cms.section></main>
@endsection
