@extends('layouts.app')
@section('title', \App\Support\Cms::meta('contact', 'title', 'Contact'))
@section('description', \App\Support\Cms::meta('contact', 'description', 'Get in touch with the Churpaw team: questions, orders, returns and wholesale enquiries.'))
@section('content')
<main id="main">@include('partials.page-hero', ['k' => 'contact', 'title' => 'Contact'])
<x-cms.section key="contact.main" label="Form and contact details">
<section class="section tint"><div class="wrap cgrid">
  <div class="box"><x-cms.t key="contact.form.title" tag="h2" class="h3">Send Us a Message</x-cms.t>
    <form id="contact-form" action="{{ route('contact.store') }}" method="post" novalidate>
      @csrf
      <div class="hp" aria-hidden="true"><label>Leave this empty<input name="website" tabindex="-1" autocomplete="off"></label></div>
      <div class="two">
        <label><x-cms.t key="contact.form.name">Name</x-cms.t><input name="name" value="{{ old('name') }}" required autocomplete="name" @error('name') aria-invalid="true" @enderror>@error('name')<span class="err">{{ $message }}</span>@enderror</label>
        <label><x-cms.t key="contact.form.email">Email</x-cms.t><input name="email" type="email" value="{{ old('email') }}" required autocomplete="email" @error('email') aria-invalid="true" @enderror>@error('email')<span class="err">{{ $message }}</span>@enderror</label>
      </div>
      <label><x-cms.t key="contact.form.subject">Subject</x-cms.t><input name="subject" value="{{ old('subject') }}">@error('subject')<span class="err">{{ $message }}</span>@enderror</label>
      <label><x-cms.t key="contact.form.message">Message</x-cms.t><textarea name="message" rows="5" required @error('message') aria-invalid="true" @enderror>{{ old('message') }}</textarea>@error('message')<span class="err">{{ $message }}</span>@enderror</label>
      <button class="btn"><x-cms.t key="contact.form.button">Send Message</x-cms.t></button>
      @if(session('status'))<p class="form-msg" role="status">{{ session('status') }}</p>@endif
      @error('website')<p class="err">{{ $message }}</p>@enderror
    </form></div>
  <div class="box"><x-cms.t key="contact.info.title" tag="h2" class="h3">Contact Information</x-cms.t><ul class="cinfo">
    <li><span class="ico"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.500"/></svg></span><div><x-cms.t key="contact.info.office" tag="b">Our Office</x-cms.t><br>{{ $site['address'] }}</div></li>
    <li><span class="ico"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span><div><x-cms.t key="contact.info.email" tag="b">Email Us</x-cms.t><br><a href="mailto:{{ $site['email'] }}">{{ $site['email'] }}</a></div></li>
    <li><span class="ico"><svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h4l2 5-2.500 1.500a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A15 15 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg></span><div><x-cms.t key="contact.info.call" tag="b">Call Us</x-cms.t><br><a href="tel:{{ preg_replace('/[^\d+]/', '', $site['phone']) }}">{{ $site['phone'] }}</a></div></li></ul>
    <x-cms.manage :href="route('admin.settings.edit')" label="Change address, email and phone" /></div>
</div></section>
</x-cms.section>
<x-cms.section key="contact.faq" label="FAQ">
<section class="section white" id="faq"><div class="wrap narrow center"><x-cms.t key="contact.faq.title" tag="h2">Frequently Asked Questions</x-cms.t><x-cms.t key="contact.faq.sub" tag="p" class="sub" type="inline">Find quick answers to common questions below.</x-cms.t>
  <div class="faq"><details id="returns"><summary><x-cms.t key="contact.faq.1.q">What is your return policy?</x-cms.t></summary><x-cms.t key="contact.faq.1.a" tag="p" type="inline">We offer 30-day returns on unused items in their original packaging. Questions about a return? <a href="#contact-form">Send us a message</a>.</x-cms.t></details><details><summary><x-cms.t key="contact.faq.2.q">How do I care for my plush bed?</x-cms.t></summary><x-cms.t key="contact.faq.2.a" tag="p" type="inline">Covers are removable and machine-washable. Wash on a gentle cold cycle and air dry.</x-cms.t></details><details id="shipping"><summary><x-cms.t key="contact.faq.3.q">Do you ship internationally?</x-cms.t></summary><x-cms.t key="contact.faq.3.a" tag="p" type="inline">We ship to most countries. Costs and delivery times are calculated at checkout.</x-cms.t></details></div></div></section>
</x-cms.section>
<x-cms.section key="contact.studio" label="Visit our studio">
<section class="section tint"><div class="wrap"><div class="box wide"><x-cms.t key="contact.studio.title" tag="h2" class="h3">Visit Our Studio</x-cms.t>
  <x-cms.t key="contact.studio.text" tag="p" class="max" type="inline">We'd love to meet your furry friend! Stop by to explore our curated range of products and get personalized support from our team.</x-cms.t>
  <dl class="dl"><x-cms.t key="contact.studio.address" tag="dt">Address:</x-cms.t><dd>{{ $site['address'] }}</dd><x-cms.t key="contact.studio.email" tag="dt">Email:</x-cms.t><dd><a href="mailto:{{ $site['email'] }}">{{ $site['email'] }}</a></dd><x-cms.t key="contact.studio.phone" tag="dt">Phone:</x-cms.t><dd><a href="tel:{{ preg_replace('/[^\d+]/', '', $site['phone']) }}">{{ $site['phone'] }}</a></dd><x-cms.t key="contact.studio.hours" tag="dt">Hours:</x-cms.t><dd>{{ $site['hours'] }}</dd></dl>
  <x-cms.manage :href="route('admin.settings.edit')" label="Change opening hours and details" /></div></div></section>
</x-cms.section></main>
@endsection
