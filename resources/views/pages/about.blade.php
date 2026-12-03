@extends('layouts.app')
@section('title', \App\Support\Cms::meta('about', 'title', 'About'))
@section('description', \App\Support\Cms::meta('about', 'description', 'The story of Churpaw: Himalayan churpi dog chews made from yak and cow milk, lime and salt.'))
@section('content')
<main id="main">@include('partials.page-hero', ['k' => 'about', 'title' => 'About'])

<x-cms.section key="about.intro" label="Introduction">
<section class="section tint"><div class="wrap split">
  <div class="rounded"><x-cms.img key="about.intro.image" src="img/about-us.jpg" alt="About Us" data-ph="About Us" /></div>
  <div><p class="eyebrow"><x-cms.t key="about.intro.eyebrow">ABOUT US</x-cms.t><i></i></p><x-cms.t key="about.intro.title" tag="h2">Rooted in Love, Built for Paws</x-cms.t></div></div></section>
</x-cms.section>

<x-cms.section key="about.heritage" label="Heritage and recipe">
<section class="section white heritage" id="heritage"><div class="wrap center">
  <p class="eyebrow c"><x-cms.t key="about.heritage.eyebrow">OUR HERITAGE</x-cms.t><i></i></p>
  <x-cms.t key="about.heritage.title" tag="h2">Churpi Dog Chew &amp; Its Ancient Roots</x-cms.t><div class="rule" aria-hidden="true"></div>
  <x-cms.t key="about.heritage.lead1" tag="div" class="lead" type="rich"><p>Legend says Tibetan Mastiffs once guarded the monasteries of the Himalayas. The monks were vegetarian, so the dogs were fed hard, protein-rich churpi, and were said to grow strong enough to snap metal chains if their masters were ever threatened.</p>
    <p>Made to a recipe handed down through generations, churpi is a hardened cheese crafted by hand in the high Himalayan foothills. It keeps the goodness of milk where fresh vegetables are scarce, and people and pets there still enjoy it today.</p></x-cms.t>
  <div class="recipe" role="group" aria-label="How churpi is made">
    <figure><x-cms.img key="about.recipe.1.image" src="img/ing-yak.svg" alt="Yak" width="300" height="220" loading="lazy" /><figcaption><x-cms.t key="about.recipe.1.label" tag="em">Yak &amp; Cow Milk</x-cms.t><x-cms.t key="about.recipe.1.amount" tag="strong">7 Gallons</x-cms.t></figcaption></figure>
    <span class="op" aria-label="plus">+</span>
    <figure><x-cms.img key="about.recipe.2.image" src="img/ing-salt.svg" alt="Himalayan salt crystals" width="300" height="220" loading="lazy" /><figcaption><x-cms.t key="about.recipe.2.label" tag="em">Himalayan Salt</x-cms.t><x-cms.t key="about.recipe.2.amount" tag="strong">1 Pinch</x-cms.t></figcaption></figure>
    <span class="op" aria-label="plus">+</span>
    <figure><x-cms.img key="about.recipe.3.image" src="img/ing-lime.svg" alt="Limes" width="300" height="220" loading="lazy" /><figcaption><x-cms.t key="about.recipe.3.label" tag="em">Lime</x-cms.t><x-cms.t key="about.recipe.3.amount" tag="strong">1 Piece</x-cms.t></figcaption></figure>
    <span class="op" aria-label="makes">=</span>
    <figure><x-cms.img key="about.recipe.4.image" src="img/ing-churpi.svg" alt="Churpi chew sticks" width="300" height="220" loading="lazy" /><figcaption><x-cms.t key="about.recipe.4.label" tag="em">Churpi</x-cms.t><x-cms.t key="about.recipe.4.amount" tag="strong">2 Pounds</x-cms.t></figcaption></figure>
  </div>
  <x-cms.t key="about.heritage.lead2" tag="div" class="lead" type="rich"><p>Churpaw chews are a high-protein treat made from just four natural ingredients: yak milk, cow milk, Himalayan salt and lime. The slow process takes almost four months, concentrating the goodness of the milk and giving the chew a naturally smoky, tangy flavour that dogs love.</p></x-cms.t>
</div></section>
</x-cms.section>

<x-cms.section key="about.why" label="Why Churpaw chews">
<section class="section why-chew" id="why-churpaw"><div class="wrap split">
  <div><p class="eyebrow"><x-cms.t key="about.why.eyebrow">WHY CHURPAW</x-cms.t><i></i></p><x-cms.t key="about.why.title" tag="h2">Why Churpaw Chews for Dogs?</x-cms.t><div class="rule left" aria-hidden="true"></div>
    <x-cms.t key="about.why.body" tag="div" type="rich"><p>Chewing is essential to your dog's mental and oral health, and a Churpaw chew is one of the healthiest and most fun ways to do it. It is made to an ancient Himalayan recipe and crafted by hand from yak and cow milk, lime and salt, so it is natural and long-lasting.</p>
    <p>Rich in protein and low in carbohydrate, it is a genuinely nutritious snack with real dental benefits. It also keeps your dog busy for a good while, saving your shoes and furniture from instinctive gnawing.</p></x-cms.t>
    <x-cms.link key="about.why.cta" :href="route('shop')" class="btn">Shop Chews</x-cms.link></div>
  <div class="rounded"><x-cms.img key="about.why.image" src="img/pet-dogs.svg" alt="Happy dogs" width="800" height="800" loading="lazy" /></div>
</div></section>
</x-cms.section>

<x-cms.section key="about.ways" label="Ways to enjoy">
<section class="section tint ways" id="enjoy"><div class="wrap center">
  <p class="eyebrow c"><x-cms.t key="about.ways.eyebrow">SERVING IDEAS</x-cms.t><i></i></p>
  <x-cms.t key="about.ways.title" tag="h2">Ways to Enjoy Churpaw Chews</x-cms.t><div class="rule" aria-hidden="true"></div>
  <ol class="way-grid">
    <li><x-cms.img key="about.ways.1.image" src="img/way-chews.svg" loading="lazy" /><x-cms.t key="about.ways.1.text" tag="p">Churpaw Dog Chews</x-cms.t></li>
    <li><x-cms.img key="about.ways.2.image" src="img/way-dog-chewing.svg" loading="lazy" /><x-cms.t key="about.ways.2.text" tag="p">Dog enjoying a Churpaw chew</x-cms.t></li>
    <li><x-cms.img key="about.ways.3.image" src="img/way-pieces.svg" loading="lazy" /><x-cms.t key="about.ways.3.text" tag="p">Small pieces left at the end</x-cms.t></li>
    <li><x-cms.img key="about.ways.4.image" src="img/way-microwave.svg" loading="lazy" /><x-cms.t key="about.ways.4.text" tag="p">Microwave on high for 30–45 seconds</x-cms.t></li>
    <li><x-cms.img key="about.ways.5.image" src="img/way-puffs.svg" loading="lazy" /><x-cms.t key="about.ways.5.text" tag="p">Turns into delicious puffs</x-cms.t></li>
    <li><x-cms.img key="about.ways.6.image" src="img/way-dog-treat.svg" loading="lazy" /><x-cms.t key="about.ways.6.text" tag="p">Let the puff cool for 2–3 minutes, then give it back as a treat</x-cms.t></li>
  </ol>
</div></section>
</x-cms.section>

<x-cms.section key="about.benefits" label="Benefits">
<section class="section benefits" id="benefits"><div class="wrap">
  <x-cms.t key="about.benefits.title" tag="h2" class="center">Churpaw Chew Benefits</x-cms.t>
  <div class="ben-grid">
    <article class="ben"><b>01.</b><x-cms.t key="about.benefits.1.title" tag="h3">Natural Treat</x-cms.t><x-cms.t key="about.benefits.1.text" tag="p" type="inline">Made from yak and cow milk, a more natural option than rawhides and non-edible chews.</x-cms.t></article>
    <article class="ben"><b>02.</b><x-cms.t key="about.benefits.2.title" tag="h3">Edible Chew</x-cms.t><x-cms.t key="about.benefits.2.text" tag="p" type="inline">Many chews on the market are made from plastics or nylon, which are not edible. Churpaw gives you a nutritious chew that is safe to eat all the way through.</x-cms.t></article>
    <article class="ben"><b>03.</b><x-cms.t key="about.benefits.3.title" tag="h3">Packed with Nutrients</x-cms.t><x-cms.t key="about.benefits.3.text" tag="p" type="inline">Naturally high in protein and low in fat, with no grain or gluten. A simple, wholesome source of nutrition.</x-cms.t></article>
    <article class="ben"><b>04.</b><x-cms.t key="about.benefits.4.title" tag="h3">Better Digestion</x-cms.t><x-cms.t key="about.benefits.4.text" tag="p" type="inline">Unlike rawhides and synthetic chews, which can be hard to digest, Churpaw softens slowly as your dog gnaws and is easy to digest. The age-old process also drains the lactose from the milk.</x-cms.t></article>
    <article class="ben"><b>05.</b><x-cms.t key="about.benefits.5.title" tag="h3">Dental Benefits</x-cms.t><x-cms.t key="about.benefits.5.text" tag="p" type="inline">Hours of chewing help scrape away plaque and support your dog's dental hygiene, without the sharp edges of broken bones.</x-cms.t></article>
    <article class="ben"><b>06.</b><x-cms.t key="about.benefits.6.title" tag="h3">Safer to Chew</x-cms.t><x-cms.t key="about.benefits.6.text" tag="p" type="inline">Small plastic and nylon chews can be a choking hazard. Our chew softens with moisture, and the last small piece can be microwaved into a crunchy puff.</x-cms.t></article>
    <article class="ben"><b>07.</b><x-cms.t key="about.benefits.7.title" tag="h3">No Chemicals</x-cms.t><x-cms.t key="about.benefits.7.text" tag="p" type="inline">No harmful chemicals, preservatives or artificial flavours at any stage of production.</x-cms.t></article>
    <article class="ben"><b>08.</b><x-cms.t key="about.benefits.8.title" tag="h3">Clean &amp; Safe</x-cms.t><x-cms.t key="about.benefits.8.text" tag="p" type="inline">Each batch is heated thoroughly during preparation, leaving very little chance of bacterial contamination, unlike chews made from animal parts.</x-cms.t></article>
    <article class="ben cta"><x-cms.t key="about.benefits.cta.title" tag="h3">Why not choose a natural, preservative-free chew that is durable and long-lasting?</x-cms.t><x-cms.link key="about.benefits.cta" :href="route('shop')" class="btn">Shop Now</x-cms.link></article>
  </div>
</div></section>
</x-cms.section>

@include('partials.certs', ['page' => 'about'])

<x-cms.section key="about.choose" label="Why choose us">
<section class="section white" id="why"><div class="wrap center">
  <p class="eyebrow c"><x-cms.t key="about.choose.eyebrow">WHY CHOOSE US</x-cms.t><i></i></p>
  <x-cms.t key="about.choose.title" tag="h2">Why Choose Churpaw?</x-cms.t><x-cms.t key="about.choose.sub" tag="p" class="sub" type="inline">We create thoughtful, high-quality essentials that keep tails wagging — and hearts full.</x-cms.t>
  <div class="cards3">
    <article class="feat"><span class="ico"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="7" cy="10" r="2"/><circle cx="12" cy="7" r="2"/><circle cx="17" cy="10" r="2"/><path d="M12 12c-3 0-5 3-5 5 0 2 2 2 5 1 3 1 5 1 5-1 0-2-2-5-5-5z"/></svg></span><div><x-cms.t key="about.choose.1.title" tag="h3">Premium Quality</x-cms.t><x-cms.t key="about.choose.1.text" tag="p" type="inline">Only the finest materials and craftsmanship for your beloved pets.</x-cms.t></div></article>
    <article class="feat"><span class="ico"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.5A4 4 0 0 1 19 10c0 5.500-7 10-7 10z"/></svg></span><div><x-cms.t key="about.choose.2.title" tag="h3">Expert Care</x-cms.t><x-cms.t key="about.choose.2.text" tag="p" type="inline">Designed by veterinarians and pet care specialists.</x-cms.t></div></article>
    <article class="feat"><span class="ico"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg></span><div><x-cms.t key="about.choose.3.title" tag="h3">Trusted Brand</x-cms.t><x-cms.t key="about.choose.3.text" tag="p" type="inline">Thousands of happy pet parents trust our products worldwide.</x-cms.t></div></article>
  </div></div></section>
</x-cms.section>

<x-cms.section key="about.mission" label="Mission banner">
<section class="mission" id="mission"><div class="m-bg"><x-cms.img key="about.mission.image" src="img/mission.jpg" data-ph="Mission background" /></div><div class="wrap center">
  <p class="eyebrow c"><x-cms.t key="about.mission.eyebrow">OUR MISSION</x-cms.t><i></i></p><x-cms.t key="about.mission.title" tag="h2">Made with &amp; Purpose</x-cms.t><x-cms.t key="about.mission.text" tag="p" type="inline">Every Churpaw product is ethically crafted for pets &amp; planet.</x-cms.t>
  <x-cms.link key="about.mission.cta" :href="route('about').'#mission'" class="btn">Learn About Our Ethics<x-slot:icon> <svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg></x-slot:icon></x-cms.link></div></section>
</x-cms.section>

<x-cms.section key="about.testimonials" label="Testimonials">
<section class="section" id="testimonials"><div class="wrap">
  <div class="row-head"><div><p class="eyebrow"><x-cms.t key="about.testimonials.eyebrow">TESTIMONIALS</x-cms.t><i></i></p><x-cms.t key="about.testimonials.title" tag="h2" class="caps">Customer Feedbacks About Us</x-cms.t><x-cms.t key="about.testimonials.sub" tag="p" class="muted">Happy Customers!</x-cms.t></div>
    <div class="arrows"><button class="round" data-scroll="#t-track" data-dir="-1" aria-label="Previous"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button><button class="round" data-scroll="#t-track" data-dir="1" aria-label="Next"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button></div></div>
  <div class="track" id="t-track">
    <article class="tcard"><div class="av"><x-cms.img key="about.testimonials.1.image" src="img/testimonial-sarah.jpg" alt="Sarah Johnson" data-ph="Sarah" /></div><div><x-cms.t key="about.testimonials.1.name" tag="h3">Sarah Johnson</x-cms.t><x-cms.t key="about.testimonials.1.role" tag="p" class="muted">Dog Mom</x-cms.t><div class="stars" aria-label="5 stars"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg></div><x-cms.t key="about.testimonials.1.text" tag="p" type="inline">Churpaw has completely transformed how I shop for my golden retriever. The quality of their products is unmatched!</x-cms.t></div></article>
    <article class="tcard"><div class="av"><x-cms.img key="about.testimonials.2.image" src="img/testimonial-michael.jpg" alt="Michael Chen" data-ph="Michael" /></div><div><x-cms.t key="about.testimonials.2.name" tag="h3">Michael Chen</x-cms.t><x-cms.t key="about.testimonials.2.role" tag="p" class="muted">Cat Owner</x-cms.t><div class="stars" aria-label="5 stars"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9z"/></svg></div><x-cms.t key="about.testimonials.2.text" tag="p" type="inline">Amazing customer service and premium products. My cats are pampered with their new accessories. Worth every penny!</x-cms.t></div></article>
  </div></div></section>
</x-cms.section>

@if($saleShown || \App\Support\Cms::editing())
<x-cms.section key="about.promo" label="Sale banner">
<section class="section"><div class="wrap"><div class="promo">
  <div class="promo-img"><x-cms.img key="about.promo.image" src="img/promo.jpg" alt="Save up to {{ $saleMax }}%" data-ph="Sale banner" /></div>
  <div class="promo-txt"><x-cms.t key="about.promo.pill" class="pill">LIMITED OFFER</x-cms.t><h2><x-cms.t key="about.promo.upto">SAVE UP TO</x-cms.t> {{ $saleMax }}%</h2><x-cms.t key="about.promo.text" tag="p" type="inline">Our semi-annual sale is here. Treat your best friend to something special.</x-cms.t><x-cms.link key="about.promo.cta" :href="$saleUrl" class="btn">SHOP NOW</x-cms.link></div>
  <div class="marquee" aria-hidden="true"><div>@for($i = 0; $i < 4; $i++)<x-cms.t key="about.promo.m1">FREE SHIPPING ON ORDERS OVER $50</x-cms.t><x-cms.t key="about.promo.m2">100% SATISFACTION GUARANTEE</x-cms.t><x-cms.t key="about.promo.m3">SAVE UP TO {{ $saleMax }}% OFF</x-cms.t><x-cms.t key="about.promo.m4">FAST EXPRESS DELIVERY</x-cms.t>@endfor</div></div>
</div></div></section>
</x-cms.section>
@endif</main>
@endsection
