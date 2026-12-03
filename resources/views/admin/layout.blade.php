<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') · Churpaw admin</title><meta name="robots" content="noindex,nofollow"><meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/admin.css') }}">@stack('head')</head>
<body>
@include('admin.partials.icons')
<div class="app">
  <aside class="side" id="side" aria-label="Admin navigation">
    <a class="brand" href="{{ route('admin.dashboard') }}">CHURPAW <small>ADMIN</small></a>
    <nav>
      <a class="nav @if(request()->routeIs('admin.dashboard')) on @endif" href="{{ route('admin.dashboard') }}"><svg class="i"><use href="#i-dash"/></svg>Dashboard</a>
      <div class="nav-h">Content</div>
      <a class="nav @if(request()->routeIs('admin.pages.*')) on @endif" href="{{ route('admin.pages.index') }}"><svg class="i"><use href="#i-edit"/></svg>Pages</a>
      <a class="nav @if(request()->routeIs('admin.products.*')) on @endif" href="{{ route('admin.products.index') }}"><svg class="i"><use href="#i-box"/></svg>Products</a>
      <a class="nav @if(request()->routeIs('admin.posts.*')) on @endif" href="{{ route('admin.posts.index') }}"><svg class="i"><use href="#i-doc"/></svg>Blog posts</a>
      <a class="nav @if(request()->routeIs('admin.categories.*')) on @endif" href="{{ route('admin.categories.index') }}"><svg class="i"><use href="#i-folder"/></svg>Categories</a>
      <a class="nav @if(request()->routeIs('admin.sales.*')) on @endif" href="{{ route('admin.sales.index') }}"><svg class="i"><use href="#i-tag"/></svg>Sales</a>
      <a class="nav @if(request()->routeIs('admin.slides.*')) on @endif" href="{{ route('admin.slides.index') }}"><svg class="i"><use href="#i-image"/></svg>Home slides</a>
      <div class="nav-h">Inbox</div>
      <a class="nav @if(request()->routeIs('admin.orders.*')) on @endif" href="{{ route('admin.orders.index') }}"><svg class="i"><use href="#i-bag"/></svg>Orders @if($newOrders)<span class="badge">{{ $newOrders }}</span>@endif</a>
      <a class="nav @if(request()->routeIs('admin.messages.*')) on @endif" href="{{ route('admin.messages.index') }}"><svg class="i"><use href="#i-mail"/></svg>Messages @if($unreadCount)<span class="badge">{{ $unreadCount }}</span>@endif</a>
      <a class="nav @if(request()->routeIs('admin.subscribers.*')) on @endif" href="{{ route('admin.subscribers.index') }}"><svg class="i"><use href="#i-users"/></svg>Subscribers</a>
      <div class="nav-h">Site</div>
      <a class="nav @if(request()->routeIs('admin.appearance.*')) on @endif" href="{{ route('admin.appearance.edit') }}"><svg class="i"><use href="#i-type"/></svg>Appearance</a>
      <a class="nav @if(request()->routeIs('admin.settings.*')) on @endif" href="{{ route('admin.settings.edit') }}"><svg class="i"><use href="#i-cog"/></svg>Settings</a>
    </nav>
    <div class="side-foot">
      <a class="nav" href="{{ route('home') }}" target="_blank" rel="noopener"><svg class="i"><use href="#i-ext"/></svg>View website</a>
      <div class="who"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span style="min-width:0"><b style="display:block;font-weight:500;color:#fff">{{ auth()->user()->name }}</b><span class="small" style="color:#8f8a82;overflow:hidden;text-overflow:ellipsis;display:block">{{ auth()->user()->email }}</span></span></div>
      <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="nav"><svg class="i"><use href="#i-out"/></svg>Sign out</button></form>
    </div>
  </aside>
  <div class="scrim"></div>
  <div class="main">
    <header class="top">
      <button class="btn icon menu-btn" data-menu aria-label="Menu"><svg class="i"><use href="#i-menu"/></svg></button>
      <h1>@hasSection('crumb')<span class="crumb">@yield('crumb')</span>@endif @yield('title')</h1>
      @yield('actions')
    </header>
    <main class="content">@yield('content')</main>
  </div>
</div>
<div class="toasts" aria-live="polite"></div>
@if(session('status'))<div data-flash="{{ session('status') }}" hidden></div>@endif
@if($errors->any())<div data-errors="Please check the highlighted fields ({{ $errors->count() }} {{ \Illuminate\Support\Str::plural('problem', $errors->count()) }})." hidden></div>@endif
<script src="{{ asset('assets/admin/admin.js') }}"></script>@stack('scripts')
</body></html>
