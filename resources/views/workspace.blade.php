<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>CloudNote — Workspace</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-screen overflow-hidden bg-white text-slate-900 antialiased">

<div x-data="workspaceApp()" class="flex h-screen w-screen overflow-hidden">

    {{-- Backdrop Mobile Drawer --}}
    <div x-show="drawerOpen" @click="drawerOpen = false"
         class="fixed inset-0 z-30 bg-black/40 lg:hidden" x-transition.opacity></div>

    @include('workspace.sidebar')
    @include('workspace.editor')
    @include('workspace.note-list')
    @include('workspace.modals')

</div>
</body>
</html>