<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Noteplus — Workspace</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-screen overflow-hidden bg-white text-slate-900 antialiased">

<div x-data="workspaceApp()" class="flex h-screen w-screen overflow-hidden">
    @include('workspace.sidebar')
    @include('workspace.editor')
    @include('workspace.note-list')
    @include('workspace.modals')
</div>
<div x-data="workspaceApp()"
     @keydown.window.ctrl.k.prevent="openSearchModal()"
     @keydown.window.meta.k.prevent="openSearchModal()"
     @keydown.window.ctrl.s.prevent="saveNoteNow()"
     @keydown.window.meta.s.prevent="saveNoteNow()"
     class="relative flex h-screen w-screen overflow-hidden">

    {{-- Backdrop Mobile Drawer --}}
    <div x-show="sidebarOpen" @click="sidebarOpen = false"
         class="fixed inset-0 z-30 bg-black/40 lg:hidden" style="display:none;"></div>

    @include('workspace.sidebar')
    @include('workspace.editor')
    @include('workspace.note-list')
    @include('workspace.modals')
</div>
</body>
</html>
