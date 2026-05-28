<nav class="flex text-sm text-gray-600 mb-4 bg-gray-100 px-4 py-2 rounded-md shadow-sm" aria-label="Breadcrumb">
    <ol class="inline-flex items-center space-x-1 md:space-x-3">
        @foreach($items as $item)
            <li class="inline-flex items-center">
                @if(!$loop->last)
                    <a href="{{ $item['url'] }}" class="inline-flex items-center hover:text-blue-700 font-medium">
                        @if(isset($item['icon']))<i class="{{ $item['icon'] }} mr-1"></i>@endif
                        {{ $item['label'] }}
                    </a>
                    <span class="mx-2 text-gray-400">/</span>
                @else
                    <span class="inline-flex items-center text-blue-800 font-semibold">
                        @if(isset($item['icon']))<i class="{{ $item['icon'] }} mr-1"></i>@endif
                        {{ $item['label'] }}
                    </span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>

