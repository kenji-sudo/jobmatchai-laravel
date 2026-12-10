@foreach ([
    ['Resume studio', 'Build a resume that employers can understand', 'Use a clear summary, relevant skills and specific achievements. Tailor your resume to the role and check the extracted information before applying.', 'document', '/getting-started', 'Read the guide'],
    ['Career exploration', 'Find OJT, internships and part-time opportunities', 'Explore roles for your registered program, compare required skills and check the employer and school requirements before applying.', 'case', '/jobs', 'Explore jobs'],
    ['Career spotlight', 'Five ways to prepare for an interview', 'Research the company, review the job description, practise your introduction, prepare examples of your work and plan questions for the interviewer.', 'calendar', '/portal/assistant', 'Practise with Jay-Jay'],
    ['Skills development', 'Build skills for your next career step', 'Explore skills across industries, identify gaps in your profile and record only skills you can demonstrate.', 'award', '/skills', 'Browse skills'],
] as [$kicker, $title, $text, $icon, $href, $cta])
    <article class="card feed18-resource">
        <div><p class="feed18-kicker">{{ $kicker }} · Career guide</p><h2>{{ $title }}</h2><p>{{ $text }}</p><a class="feed18-gold" href="{{ $href }}">{{ $cta }} →</a></div>
        <img src="{{ jm_asset('/images/jobmatch/current/ws17-'.$icon.'.svg') }}" alt="" width="124" height="124" loading="lazy" />
    </article>
@endforeach
