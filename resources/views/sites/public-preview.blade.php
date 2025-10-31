<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $site->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-white dark:bg-gray-900">
    @php
        $globalComponents = $globalComponents ?? [];
    @endphp

    {{-- Render global header components first --}}
    @foreach ($globalComponents as $component)
        @if ($component['type'] === 'header')
            <div class="component-global component-{{ $component['type'] }}">
                {!! $component['content'] !!}
            </div>
        @endif
    @endforeach

    {{-- Render page content --}}
    @if (!empty($pageContent))
        <div class="component-page-content">
            {!! $pageContent !!}
        </div>
    @endif

    {{-- Render other global components (section, custom) in between --}}
    @foreach ($globalComponents as $component)
        @if (!in_array($component['type'], ['header', 'footer']))
            <div class="component-global component-{{ $component['type'] }}">
                {!! $component['content'] !!}
            </div>
        @endif
    @endforeach

    {{-- Render global footer components last --}}
    @foreach ($globalComponents as $component)
        @if ($component['type'] === 'footer')
            <div class="component-global component-{{ $component['type'] }}">
                {!! $component['content'] !!}
            </div>
        @endif
    @endforeach
</body>
</html>

