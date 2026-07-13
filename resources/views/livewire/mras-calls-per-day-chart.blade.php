@if ($isMras)
    <div
        x-data="{
            activeIndex: null,
            points: @js($chart['pointData']),
            nearestPoint(event) {
                const svg = this.$refs.chartSvg;
                const point = svg.createSVGPoint();

                point.x = event.clientX;
                point.y = event.clientY;

                const cursor = point.matrixTransform(svg.getScreenCTM().inverse());

                this.activeIndex = this.points.reduce((nearest, point, index) => {
                    return Math.abs(point.x - cursor.x) < Math.abs(this.points[nearest].x - cursor.x) ? index : nearest;
                }, 0);
            },
            callLabel(value) {
                return value === 1 ? 'call' : 'calls';
            },
        }"
        class="rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900"
    >
        <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
            <h3 class="text-base font-semibold text-gray-950 dark:text-white">
                MRAS Calls - {{ $chart['monthLabel'] }}
            </h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Daily call activity for the selected month, showing total MRAS calls per day.
            </p>
        </div>

        <div class="overflow-x-auto px-4 py-5">
            <svg
                x-ref="chartSvg"
                x-on:pointermove="nearestPoint($event)"
                x-on:pointerleave="activeIndex = null"
                role="img"
                aria-label="MRAS daily call activity chart for {{ $chart['monthLabel'] }}"
                viewBox="0 0 {{ $chart['chartWidth'] }} {{ $chart['chartHeight'] }}"
                class="min-w-[48rem] cursor-crosshair text-gray-500 dark:text-gray-400"
            >
                @foreach ($chart['yAxis'] as $tick)
                    <line
                        x1="{{ $chart['plotLeft'] }}"
                        y1="{{ $tick['y'] }}"
                        x2="{{ $chart['chartWidth'] - $chart['plotRight'] }}"
                        y2="{{ $tick['y'] }}"
                        stroke="currentColor"
                        stroke-width="1"
                        opacity="0.22"
                    />
                    <text
                        x="{{ $chart['plotLeft'] - 10 }}"
                        y="{{ $tick['y'] + 4 }}"
                        text-anchor="end"
                        class="fill-current text-[11px]"
                    >
                        {{ $tick['label'] }}
                    </text>
                @endforeach

                <path
                    d="{{ $chart['path'] }}"
                    fill="none"
                    stroke="#3b73f6"
                    stroke-width="3"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="transition-all duration-200 ease-out"
                />

                @foreach ($chart['values'] as $index => $value)
                    @php
                        $point = $chart['pointData'][$index];
                        $callLabel = \Illuminate\Support\Str::plural('call', $value);
                    @endphp
                    <circle
                        cx="{{ $point['x'] }}"
                        cy="{{ $point['y'] }}"
                        r="3.5"
                        fill="#3b73f6"
                        stroke="#ffffff"
                        stroke-width="2"
                        class="transition-all duration-150 ease-out"
                    >
                        <title>{{ $chart['labels'][$index] }}: {{ $value }} {{ $callLabel }}</title>
                    </circle>
                @endforeach

                <g x-show="activeIndex !== null" x-cloak>
                    <line
                        x-bind:x1="points[activeIndex].x"
                        y1="{{ $chart['plotTop'] }}"
                        x-bind:x2="points[activeIndex].x"
                        y2="{{ $chart['chartHeight'] - $chart['plotBottom'] }}"
                        stroke="#9ca3af"
                        stroke-width="1"
                        stroke-dasharray="4 4"
                    />
                    <circle
                        x-bind:cx="points[activeIndex].x"
                        x-bind:cy="points[activeIndex].y"
                        r="8"
                        fill="#2563eb"
                        stroke="#ffffff"
                        stroke-width="2"
                    />
                    <foreignObject
                        x-bind:x="Math.min(Math.max(points[activeIndex].x + 12, {{ $chart['plotLeft'] }}), {{ $chart['chartWidth'] - 170 }})"
                        x-bind:y="Math.max(points[activeIndex].y - 30, {{ $chart['plotTop'] + 4 }})"
                        width="150"
                        height="70"
                    >
                        <div class="rounded-md border border-gray-200 bg-white px-3 py-2 text-sm shadow-lg dark:border-gray-700 dark:bg-gray-800">
                            <p class="font-medium text-gray-950 dark:text-white" x-text="points[activeIndex].label"></p>
                            <div class="mt-2 flex items-center gap-2">
                                <span class="size-3 rounded-full bg-blue-600"></span>
                                <span class="truncate text-gray-700 dark:text-gray-200">{{ $chart['seriesLabel'] }}:</span>
                                <strong class="text-gray-950 dark:text-white" x-text="points[activeIndex].value"></strong>
                            </div>
                        </div>
                    </foreignObject>
                    <foreignObject
                        x-bind:x="points[activeIndex].x - 29"
                        y="{{ $chart['chartHeight'] - 55 }}"
                        width="58"
                        height="38"
                    >
                        <div class="rounded-sm border border-gray-300 bg-gray-50 px-2 py-1 text-center text-sm text-gray-800 shadow-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100" x-text="points[activeIndex].label"></div>
                    </foreignObject>
                </g>

                @foreach ($chart['labels'] as $index => $label)
                    @php
                        $point = $chart['pointData'][$index];
                    @endphp

                    <text
                        x="{{ $point['x'] }}"
                        y="{{ $chart['chartHeight'] - 20 }}"
                        text-anchor="end"
                        transform="rotate(-45 {{ $point['x'] }} {{ $chart['chartHeight'] - 20 }})"
                        class="fill-current text-[11px]"
                    >
                        {{ $label }}
                    </text>
                @endforeach
            </svg>
        </div>

        <div class="flex flex-wrap gap-4 border-t border-gray-100 px-5 py-3 text-sm dark:border-gray-800">
            <span class="font-medium text-gray-700 dark:text-gray-200">
                Total calls: <span class="text-primary-600 dark:text-primary-400">{{ $chart['totalCalls'] }}</span>
            </span>
            <span class="font-medium text-gray-700 dark:text-gray-200">
                Peak day: <span class="text-primary-600 dark:text-primary-400">{{ $chart['peakCalls'] }}</span>
            </span>
        </div>
    </div>
@endif
