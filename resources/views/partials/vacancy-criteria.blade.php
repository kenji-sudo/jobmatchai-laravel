{{-- Port of Views/Shared/_VacancyCriteriaFields.cshtml. Needs $criteria (VacancyCriteria), $catalog (skills) and $selected (skill ids). --}}
@php $selected = array_map('strval', $selected ?? []); @endphp
<fieldset class="criteria-fieldset">
    <legend>Matching criteria</legend>
    <p class="criteria-help">Candidates are scored only on the criteria you set here and on the minimum experience above: required skills (50 points, at least one is required), accepted programs (25), certifications (15) and experience (10). Anything you leave blank is not counted.</p>

    <div class="jm-required-skills" data-required-skills>
    <h3 class="criteria-heading">Required skills <span class="jm-required-mark" aria-hidden="true"></span> <small>Choose at least 1, up to {{ \App\Services\Career\VacancyCriteria::MAX_REQUIRED_SKILLS }}</small></h3>
    @if ($catalog->isEmpty())
        <p class="csharp-alert">The skills catalog is empty, so required skills cannot be chosen yet. Ask the Placement Office to add skills to the catalog.</p>
    @else
        @foreach ($catalog->groupBy('category')->sortKeys() as $category => $group)
            <div class="criteria-group" role="group" aria-label="{{ $category }} skills">
                <p class="criteria-group-name">{{ $category }}</p>
                <div class="criteria-options">
                    @foreach ($group->sortBy('name') as $skill)
                        <label class="criteria-option"><input type="checkbox" name="RequiredSkillIds[]" data-required-skill value="{{ $skill->id }}" @checked(in_array((string) $skill->id, $selected, true))> {{ $skill->name }}</label>
                    @endforeach
                </div>
            </div>
        @endforeach
    @endif
    </div>

    <h3 class="criteria-heading">Accepted programs</h3>
    <div class="criteria-options" role="group" aria-label="Accepted programs">
        @foreach (\App\Support\AcademicPrograms::ALL as $code => $name)
            <label class="criteria-option"><input type="checkbox" name="Programs[]" value="{{ $code }}" @checked($criteria->hasProgram($code))> {{ $name }} ({{ $code }})</label>
        @endforeach
    </div>
    <label>Other accepted programs (optional) <small>Separate programs with semicolons.</small>
        <input name="OtherPrograms" value="{{ $criteria->otherPrograms() }}" maxlength="300">
    </label>

    <label>Required certifications (optional) <small>One per line, using the exact certificate name candidates record, for example Azure Fundamentals.</small>
        <textarea name="RequiredCertifications" rows="3" maxlength="500">{{ implode("\n", $criteria->certifications) }}</textarea>
    </label>
</fieldset>
