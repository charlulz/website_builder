<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $site->name }} - Preview</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        
        /* Hover editing styles */
        .editable-section {
            position: relative;
            transition: outline 0.2s ease;
        }
        
        .editable-section:hover {
            outline: 2px dashed #3B82F6;
            outline-offset: 2px;
        }
        
        .section-controls {
            position: absolute;
            top: 0;
            right: 0;
            display: none;
            gap: 4px;
            z-index: 1000;
            pointer-events: auto;
        }
        
        .editable-section:hover .section-controls {
            display: flex;
        }
        
        .section-control-btn {
            padding: 4px 8px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 0 0 0 4px;
            cursor: pointer;
            transition: background 0.2s;
        }
        
        .edit-btn {
            background: #3B82F6;
            color: white;
        }
        
        .edit-btn:hover {
            background: #2563EB;
        }
        
        .delete-btn {
            background: #EF4444;
            color: white;
            border-radius: 0;
        }
        
        .delete-btn:hover {
            background: #DC2626;
        }
    </style>
</head>
<body class="bg-white dark:bg-gray-900">
    @php
        $globalComponents = $globalComponents ?? [];
    @endphp

    {{-- Render global header components first --}}
    @foreach ($globalComponents as $index => $component)
        @if ($component['type'] === 'header' && isset($component['id']))
            <div class="editable-section component-global component-{{ $component['type'] }}" data-component-id="{{ $component['id'] }}" data-component-type="{{ $component['type'] }}">
                <div class="section-controls">
                    <div class="section-control-btn edit-btn" onclick="editSection({{ $component['id'] }}, '{{ $component['type'] }}', {{ $index }})">
                        ✏️ Edit
                    </div>
                    <div class="section-control-btn delete-btn" onclick="deleteSection({{ $component['id'] }}, '{{ $component['type'] }}', {{ $index }})">
                        🗑️ Delete
                    </div>
                </div>
                {!! $component['content'] !!}
            </div>
        @endif
    @endforeach

    {{-- Render page content --}}
    @if (!empty($pageContent))
        <div class="editable-section component-page-content" data-section-type="page-content">
            <div class="section-controls">
                <div class="section-control-btn edit-btn" onclick="editSection('page-content', 'page-content', -1)">
                    ✏️ Edit
                </div>
            </div>
            {!! $pageContent !!}
        </div>
    @endif

    {{-- Render other global components (section, custom) in between --}}
    @foreach ($globalComponents as $index => $component)
        @if (!in_array($component['type'], ['header', 'footer']) && isset($component['id']))
            <div class="editable-section component-global component-{{ $component['type'] }}" data-component-id="{{ $component['id'] }}" data-component-type="{{ $component['type'] }}">
                <div class="section-controls">
                    <div class="section-control-btn edit-btn" onclick="editSection({{ $component['id'] }}, '{{ $component['type'] }}', {{ $index }})">
                        ✏️ Edit
                    </div>
                    <div class="section-control-btn delete-btn" onclick="deleteSection({{ $component['id'] }}, '{{ $component['type'] }}', {{ $index }})">
                        🗑️ Delete
                    </div>
                </div>
                {!! $component['content'] !!}
            </div>
        @endif
    @endforeach

    {{-- Render global footer components last --}}
    @foreach ($globalComponents as $index => $component)
        @if ($component['type'] === 'footer' && isset($component['id']))
            <div class="editable-section component-global component-{{ $component['type'] }}" data-component-id="{{ $component['id'] }}" data-component-type="{{ $component['type'] }}">
                <div class="section-controls">
                    <div class="section-control-btn edit-btn" onclick="editSection({{ $component['id'] }}, '{{ $component['type'] }}', {{ $index }})">
                        ✏️ Edit
                    </div>
                    <div class="section-control-btn delete-btn" onclick="deleteSection({{ $component['id'] }}, '{{ $component['type'] }}', {{ $index }})">
                        🗑️ Delete
                    </div>
                </div>
                {!! $component['content'] !!}
            </div>
        @endif
    @endforeach

    <script>
        function editSection(id, type, index) {
            console.log('Edit section:', id, type, index);
            // Send message to parent window
            window.parent.postMessage({
                type: 'edit-section',
                id: id,
                sectionType: type,
                index: index
            }, '*');
        }
        
        function deleteSection(id, type, index) {
            console.log('Delete section clicked:', id, type, index);
            if (confirm('Are you sure you want to delete this section?')) {
                console.log('Sending delete message to parent');
                // Send message to parent window
                window.parent.postMessage({
                    type: 'delete-section',
                    id: id,
                    sectionType: type,
                    index: index
                }, '*');
                console.log('Message sent');
            }
        }
        
        // Debug: Log components data
        console.log('Global components:', @json($globalComponents));
    </script>
</body>
</html>

