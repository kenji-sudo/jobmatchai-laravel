<?php

namespace App\Http\Controllers;

use App\Models\Skill;
use App\Support\StarterSkills;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Staff maintain the skills catalog used for resume skill recognition and vacancy requirements (C# SkillCatalogController). */
class SkillCatalogController extends Controller
{
    public const CATEGORIES = ['Technical', 'Soft', 'Language', 'Tool'];

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $all = Skill::query()->orderBy('name')->get();
        $names = $all->map(fn ($s) => mb_strtolower(trim($s->name)))->all();

        return view('staff.skills', [
            'skills' => $all, 'query' => $q,
            'shown' => $q === '' ? $all : $all->filter(fn ($s) => mb_stripos($s->name, $q) !== false),
            'missingStarter' => collect(StarterSkills::ALL)->contains(fn ($s) => ! in_array(mb_strtolower($s[0]), $names, true)),
            'starterCount' => count(StarterSkills::ALL),
        ]);
    }

    private function invalid(?string $name, ?string $category, ?string $description): ?string
    {
        $name = trim((string) $name);
        if ($name === '' || mb_strlen($name) > 100) {
            return 'Enter a skill name of up to 100 characters.';
        }
        if (! in_array($category, self::CATEGORIES, true)) {
            return 'Choose a category.';
        }
        if (mb_strlen((string) $description) > 500) {
            return 'Keep the description within 500 characters.';
        }

        return null;
    }

    private function taken(string $name, ?string $except = null): bool
    {
        return Skill::query()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->when($except, fn ($q) => $q->whereKeyNot($except))->exists();
    }

    public function add(Request $request)
    {
        [$name, $category, $description] = [trim((string) $request->input('name')), $request->input('category'), trim((string) $request->input('description')) ?: null];
        if ($problem = $this->invalid($name, $category, $description)) {
            return redirect('/staff/skills')->with('Error', $problem);
        }
        if ($this->taken($name)) {
            return redirect('/staff/skills')->with('Error', "Skill {$name} already exists.");
        }
        Skill::create(['name' => $name, 'category' => $category, 'description' => $description]);

        return redirect('/staff/skills')->with('Success', "{$name} was added to the catalog.");
    }

    public function edit(Request $request, string $id)
    {
        [$name, $category, $description] = [trim((string) $request->input('name')), $request->input('category'), trim((string) $request->input('description')) ?: null];
        if ($problem = $this->invalid($name, $category, $description)) {
            return redirect('/staff/skills')->with('Error', $problem);
        }
        $skill = Skill::query()->find($id);
        if (! $skill) {
            return redirect('/staff/skills')->with('Error', 'That skill is no longer in the catalog.');
        }
        if ($this->taken($name, $skill->id)) {
            return redirect('/staff/skills')->with('Error', "Skill {$name} already exists.");
        }
        $skill->update(['name' => $name, 'category' => $category, 'description' => $description]);

        return redirect('/staff/skills')->with('Success', 'Skill updated.');
    }

    public function remove(string $id)
    {
        $deleted = Skill::query()->whereKey($id)->delete();

        return redirect('/staff/skills')->with($deleted ? 'Success' : 'Error', $deleted
            ? 'Skill removed from the catalog, student profiles and vacancies.' : 'That skill is no longer in the catalog.');
    }

    public function starter()
    {
        $existing = Skill::query()->pluck('name')->map(fn ($n) => mb_strtolower(trim($n)))->all();
        $added = 0;
        DB::transaction(function () use ($existing, &$added) {
            foreach (StarterSkills::ALL as [$name, $category, $description]) {
                if (! in_array(mb_strtolower($name), $existing, true)) {
                    Skill::create(['name' => $name, 'category' => $category, 'description' => $description]);
                    $added++;
                }
            }
        });

        return redirect('/staff/skills')->with('Success', $added === 0
            ? 'Every starter skill is already in the catalog.' : "Added {$added} starter skills. Edit or remove any that do not fit WCC programs.");
    }
}
