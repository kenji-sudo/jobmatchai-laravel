{{-- Standalone on purpose: no session, database or sign-in lookups, so it still renders when those are what failed. --}}
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ $title ?? 'Something went wrong' }} | WCC JobMatchAI</title>
<link rel="icon" type="image/x-icon" href="/favicon.ico">
@foreach (['jobmatch-fonts', 'jobmatch-current', 'jobmatch-stitch', 'jobmatch-navigation', 'jobmatch-controls'] as $sheet)
<link rel="stylesheet" href="/css/{{ $sheet }}.css">
@endforeach
<link rel="stylesheet" href="/css/jobmatch-responsive.css">
<link rel="stylesheet" href="/css/jobmatch-system.css">
</head>
<body class="stitch-ui public-page">
<main id="main-content">
@include('errors.card', ['message' => $message ?? 'We could not complete that request. Please try again.'])
</main>
</body>
</html>
