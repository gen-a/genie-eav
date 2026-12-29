<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('EAV administration'))</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 2rem auto; max-width: 70rem; padding: 0 1rem; color: #222; }
        nav, .actions { display: flex; gap: 1rem; align-items: center; margin-bottom: 1.5rem; }
        label { display: block; font-weight: 600; margin: 1rem 0 .35rem; }
        input[type=text], textarea { box-sizing: border-box; width: 100%; max-width: 42rem; padding: .55rem; }
        textarea { min-height: 7rem; }
        fieldset { border: 1px solid #ccc; margin: 1rem 0; padding: 1rem; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border-bottom: 1px solid #ddd; padding: .65rem; text-align: left; }
        .status { padding: .75rem; background: #eef7ee; margin-bottom: 1rem; }
        .errors { padding: .75rem; background: #fff0f0; margin-bottom: 1rem; }
        button, .button { cursor: pointer; padding: .5rem .8rem; }
    </style>
</head>
<body>
    <nav>
        <a href="{{ route('eav_sets.index') }}">{{ __('EAV sets') }}</a>
        <a href="{{ route('eav_attributes.index') }}">{{ __('EAV attributes') }}</a>
        <a href="{{ route('eav_values.index') }}">{{ __('EAV values') }}</a>
    </nav>

    @if (session('status'))
        <div class="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="errors">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</body>
</html>
