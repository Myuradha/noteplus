<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') — Noteplus</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white text-slate-900 antialiased">

    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-2">
        <div class="hidden lg:flex items-center justify-center bg-white p-12">
            <img src="{{ asset('images/auth-illustration.svg') }}"
                 alt="Ilustrasi Noteplus"
                 class="w-full max-w-md object-contain select-none">
        </div>

        <div class="flex flex-col items-center justify-center px-6 py-12 sm:px-12">
            <div class="w-full max-w-[380px]">
                <div class="mb-7">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">@yield('heading')</h1>
                    @hasSection('subheading')
                        <p class="mt-1.5 text-sm text-slate-500">@yield('subheading')</p>
                    @endif
                </div>

                @if ($errors->any())
                    <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700">
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
        </div>
    </div>

</body>
</html>
