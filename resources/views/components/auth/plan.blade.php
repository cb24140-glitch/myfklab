@php
    $columns = [70, 132, 194, 316, 378, 440];
    $rows = [118, 182, 246];
    $takenDesks = [1, 4, 8, 13, 16];
    $chosenDesk = 10;
@endphp

<div class="auth-plan hidden lg:block lg:w-[min(100%,34rem)] lg:mt-auto lg:pt-10" data-auth-plan aria-hidden="true">
    {{-- Cropped to the walls, so the room lines up with the text above it. --}}
    <svg viewBox="28 28 505 324" focusable="false">
        <defs>
            <pattern id="auth-plan-grid" width="20" height="20" patternUnits="userSpaceOnUse">
                <path class="plan-grid" d="M20 0H0V20" fill="none" />
            </pattern>
            <radialGradient id="auth-plan-fade-gradient">
                <stop offset="0.45" stop-color="#fff" />
                <stop offset="1" stop-color="#000" />
            </radialGradient>
            <mask id="auth-plan-fade">
                <rect x="-40" y="-20" width="640" height="400" fill="url(#auth-plan-fade-gradient)" />
            </mask>
            <pattern id="auth-plan-hatch" width="6" height="6" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
                <line class="plan-hatch" x1="0" y1="0" x2="0" y2="6" />
            </pattern>
        </defs>

        <rect x="-40" y="-20" width="640" height="400" fill="url(#auth-plan-grid)" mask="url(#auth-plan-fade)" />
        <path class="plan-wall" d="M110 322H30V30H530V322H170" />
        <path class="plan-door" d="M110 322A60 60 0 0 1 170 262" />
        <line class="plan-door" x1="170" y1="322" x2="170" y2="262" />
        <line class="plan-window" x1="530" y1="70" x2="530" y2="140" />
        <line class="plan-window" x1="530" y1="190" x2="530" y2="260" />
        <rect class="plan-board" x="170" y="48" width="220" height="12" rx="4" />
        <text class="plan-label" x="280" y="82" text-anchor="middle">Teaching wall</text>
        <text class="plan-label" x="140" y="348" text-anchor="middle">Entry</text>

        @foreach ($rows as $rowIndex => $y)
            @foreach ($columns as $columnIndex => $x)
                @php($desk = $rowIndex * count($columns) + $columnIndex)
                <rect @class(['plan-desk', 'is-taken' => in_array($desk, $takenDesks, true), 'is-chosen' => $desk === $chosenDesk]) x="{{ $x }}" y="{{ $y }}" width="50" height="26" rx="5" />
                <circle class="plan-chair" cx="{{ $x + 25 }}" cy="{{ $y + 40 }}" r="7" />
            @endforeach
        @endforeach
    </svg>
</div>
